<?php

namespace Tests\Feature\Capture;

use App\Actions\Capture\ConfirmDraft;
use App\Actions\Categories\SeedDefaultCategories;
use App\Capture\ChannelManager;
use App\Capture\MessageRouter;
use App\Enums\ChannelProvider;
use App\Enums\DraftStatus;
use App\Enums\InboundMessageType;
use App\Models\Account;
use App\Models\CaptureDraft;
use App\Models\Category;
use App\Models\ChannelIdentity;
use App\Models\InboundMessage;
use App\Models\User;
use App\Models\WorkspaceMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\CreatesWorkspaces;
use Tests\Concerns\FakeChatChannel;
use Tests\TestCase;

class TextCaptureFlowTest extends TestCase
{
    use CreatesWorkspaces;
    use RefreshDatabase;

    public function test_text_message_creates_draft_confirms_transaction_learns_and_guards_duplicates(): void
    {
        $user = User::factory()->create();
        $workspace = $this->workspaceFor($user);
        $account = Account::factory()->for($workspace)->for($user)->create([
            'name' => 'GoPay',
            'balance' => 100_000,
        ]);
        app(SeedDefaultCategories::class)->handle($workspace, $user);

        ChannelIdentity::factory()->create([
            'user_id' => $user->id,
            'provider' => ChannelProvider::Telegram,
            'external_id' => '5001',
            'default_workspace_id' => $workspace->id,
        ]);

        $fake = new FakeChatChannel(ChannelProvider::Telegram);
        app(ChannelManager::class)->fake(ChannelProvider::Telegram, $fake);
        $router = app(MessageRouter::class);

        $msg = InboundMessage::recordIfNew(
            ChannelProvider::Telegram,
            't1',
            '5001',
            InboundMessageType::Text,
            ['text' => 'kopi 20rb'],
        );
        $this->assertNotNull($msg);
        $router->route($msg);

        $this->assertCount(1, $fake->sent);
        $this->assertStringContainsString('Rp 20.000', $fake->sent[0]->text);
        $draft = CaptureDraft::query()->firstOrFail();

        // Confirm via callback
        $cb = InboundMessage::recordIfNew(
            ChannelProvider::Telegram,
            'c1',
            '5001',
            InboundMessageType::Callback,
            ['callback_id' => 'cb-1', 'callback_data' => "d:{$draft->id}:ok"],
        );
        $this->assertNotNull($cb);
        $router->route($cb);

        $this->assertSame(DraftStatus::Confirmed, $draft->fresh()?->status);
        $this->assertSame(80_000, $account->fresh()?->balance);
        $this->assertDatabaseHas('capture_learnings', [
            'workspace_id' => $workspace->id,
            'token' => 'kopi',
        ]);

        // Double-confirm is idempotent
        $tx2 = app(ConfirmDraft::class)->handle($draft->fresh() ?? $draft);
        $this->assertSame($draft->fresh()?->transaction_id, $tx2->id);
        $this->assertSame(80_000, $account->fresh()?->balance);

        // Sending same text triggers duplicate guard
        $dupMsg = InboundMessage::recordIfNew(
            ChannelProvider::Telegram,
            't2',
            '5001',
            InboundMessageType::Text,
            ['text' => 'kopi 20rb'],
        );
        $this->assertNotNull($dupMsg);
        $router->route($dupMsg);
        $this->assertStringContainsString('Mirip dengan transaksi tadi', $fake->sent[1]->text);
    }

    public function test_auto_save_confirms_immediately_and_undo_respects_window(): void
    {
        $user = User::factory()->create();
        $workspace = $this->workspaceFor($user);
        $account = Account::factory()->for($workspace)->for($user)->create([
            'name' => 'BCA',
            'balance' => 200_000,
        ]);
        app(SeedDefaultCategories::class)->handle($workspace, $user);

        ChannelIdentity::factory()->create([
            'user_id' => $user->id,
            'provider' => ChannelProvider::Telegram,
            'external_id' => '6001',
            'default_workspace_id' => $workspace->id,
            'auto_save_threshold' => 80,
        ]);

        $fake = new FakeChatChannel(ChannelProvider::Telegram);
        app(ChannelManager::class)->fake(ChannelProvider::Telegram, $fake);
        $router = app(MessageRouter::class);

        $msg = InboundMessage::recordIfNew(
            ChannelProvider::Telegram,
            'a1',
            '6001',
            InboundMessageType::Text,
            ['text' => 'bakso 25rb pakai bca'],
        );
        $this->assertNotNull($msg);
        $router->route($msg);

        $this->assertStringContainsString('Tersimpan', $fake->sent[0]->text);
        $this->assertSame(175_000, $account->fresh()?->balance);
        $draft = CaptureDraft::query()->firstOrFail();

        // Undo within window restores balance
        $undoCb = InboundMessage::recordIfNew(
            ChannelProvider::Telegram,
            'u1',
            '6001',
            InboundMessageType::Callback,
            ['callback_id' => 'cb-u1', 'callback_data' => "d:{$draft->id}:undo"],
        );
        $this->assertNotNull($undoCb);
        $router->route($undoCb);

        $this->assertSame(200_000, $account->fresh()?->balance);
        $this->assertSame(DraftStatus::Rejected, $draft->fresh()?->status);

        // Undo after window is refused
        $msg2 = InboundMessage::recordIfNew(
            ChannelProvider::Telegram,
            'a2',
            '6001',
            InboundMessageType::Text,
            ['text' => 'bakso 25rb pakai bca'],
        );
        $this->assertNotNull($msg2);
        $router->route($msg2);
        $draft2 = CaptureDraft::query()->latest('id')->firstOrFail();
        $draft2->forceFill(['confirmed_at' => now()->subMinutes(15)])->save();

        $undoLate = InboundMessage::recordIfNew(
            ChannelProvider::Telegram,
            'u2',
            '6001',
            InboundMessageType::Callback,
            ['callback_id' => 'cb-u2', 'callback_data' => "d:{$draft2->id}:undo"],
        );
        $this->assertNotNull($undoLate);
        $router->route($undoLate);

        $this->assertSame(175_000, $account->fresh()?->balance);
        $this->assertStringContainsString('sudah lewat', end($fake->edited)['message']->text);
    }

    public function test_confirm_after_membership_removal_fails_safely(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $workspace = $this->workspaceFor($owner);
        $this->memberOf($workspace, $member);
        $account = Account::factory()->for($workspace)->for($owner)->create();
        app(SeedDefaultCategories::class)->handle($workspace, $owner);
        $cat = Category::query()->inWorkspace($workspace)->firstOrFail();

        $draft = CaptureDraft::factory()->create([
            'workspace_id' => $workspace->id,
            'user_id' => $member->id,
            'parsed' => [
                'type' => 'expense',
                'amount' => 15_000,
                'occurred_on' => now()->toDateString(),
                'account_id' => $account->id,
                'category_id' => $cat->id,
                'note' => 'teh',
            ],
        ]);

        WorkspaceMember::query()
            ->where('workspace_id', $workspace->id)
            ->where('user_id', $member->id)
            ->delete();

        $this->expectException(ValidationException::class);
        app(ConfirmDraft::class)->handle($draft);
    }
}
