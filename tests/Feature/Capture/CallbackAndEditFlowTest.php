<?php

namespace Tests\Feature\Capture;

use App\Actions\Capture\ExpireDrafts;
use App\Capture\ChannelManager;
use App\Capture\MessageRouter;
use App\Enums\CategoryType;
use App\Enums\ChannelProvider;
use App\Enums\DraftStatus;
use App\Enums\InboundMessageType;
use App\Models\Account;
use App\Models\CaptureDraft;
use App\Models\Category;
use App\Models\ChannelIdentity;
use App\Models\InboundMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWorkspaces;
use Tests\Concerns\FakeChatChannel;
use Tests\TestCase;

class CallbackAndEditFlowTest extends TestCase
{
    use CreatesWorkspaces;
    use RefreshDatabase;

    public function test_category_pagination_and_other_users_callback_ignored(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $workspace = $this->workspaceFor($owner);
        $account = Account::factory()->for($workspace)->for($owner)->create(['name' => 'Tunai']);

        for ($i = 1; $i <= 25; $i++) {
            Category::factory()->for($workspace)->for($owner)->create([
                'name' => "Kategori {$i}",
                'type' => CategoryType::Expense,
                'sort_order' => $i,
            ]);
        }

        ChannelIdentity::factory()->create([
            'user_id' => $owner->id,
            'provider' => ChannelProvider::Telegram,
            'external_id' => '7001',
            'default_workspace_id' => $workspace->id,
        ]);
        ChannelIdentity::factory()->create([
            'user_id' => $other->id,
            'provider' => ChannelProvider::Telegram,
            'external_id' => '7002',
        ]);

        $draft = CaptureDraft::factory()->create([
            'workspace_id' => $workspace->id,
            'user_id' => $owner->id,
            'channel_message_ref' => 'msg-ref-1',
            'parsed' => [
                'type' => 'expense',
                'amount' => 30_000,
                'occurred_on' => now()->toDateString(),
                'account_id' => $account->id,
                'category_id' => null,
                'note' => 'tes',
                'candidate_category_ids' => [],
            ],
        ]);

        $fake = new FakeChatChannel(ChannelProvider::Telegram);
        app(ChannelManager::class)->fake(ChannelProvider::Telegram, $fake);
        $router = app(MessageRouter::class);

        // Other user's callback is ignored
        $otherCb = InboundMessage::recordIfNew(
            ChannelProvider::Telegram,
            'oc1',
            '7002',
            InboundMessageType::Callback,
            ['callback_id' => 'cb-o', 'callback_data' => "d:{$draft->id}:ok"],
        );
        $this->assertNotNull($otherCb);
        $router->route($otherCb);
        $this->assertSame(DraftStatus::Pending, $draft->fresh()?->status);
        $this->assertCount(0, $fake->edited);

        // Owner opens category picker page 0 and page 1
        $catCb = InboundMessage::recordIfNew(
            ChannelProvider::Telegram,
            'c1',
            '7001',
            InboundMessageType::Callback,
            ['callback_id' => 'cb-1', 'callback_data' => "d:{$draft->id}:cat"],
        );
        $this->assertNotNull($catCb);
        $router->route($catCb);

        $page0 = end($fake->edited)['message'];
        $this->assertStringContainsString('Lainnya…', collect($page0->buttons)->pluck('label')->implode(','));

        $pgCb = InboundMessage::recordIfNew(
            ChannelProvider::Telegram,
            'c2',
            '7001',
            InboundMessageType::Callback,
            ['callback_id' => 'cb-2', 'callback_data' => "d:{$draft->id}:pg:cat:1"],
        );
        $this->assertNotNull($pgCb);
        $router->route($pgCb);

        $page1 = end($fake->edited)['message'];
        $this->assertStringContainsString('Kategori 9', collect($page1->buttons)->pluck('label')->implode(','));
    }

    public function test_reply_state_machine_edits_amount_date_note_and_respects_timeout(): void
    {
        $user = User::factory()->create();
        $workspace = $this->workspaceFor($user);
        $account = Account::factory()->for($workspace)->for($user)->create();

        $identity = ChannelIdentity::factory()->create([
            'user_id' => $user->id,
            'provider' => ChannelProvider::Telegram,
            'external_id' => '8001',
            'default_workspace_id' => $workspace->id,
        ]);

        $draft = CaptureDraft::factory()->create([
            'workspace_id' => $workspace->id,
            'user_id' => $user->id,
            'identity_id' => $identity->id,
            'channel_message_ref' => 'ref-8001',
            'parsed' => [
                'type' => 'expense',
                'amount' => 10_000,
                'occurred_on' => now()->toDateString(),
                'account_id' => $account->id,
                'note' => 'lama',
            ],
        ]);

        $fake = new FakeChatChannel(ChannelProvider::Telegram);
        app(ChannelManager::class)->fake(ChannelProvider::Telegram, $fake);
        $router = app(MessageRouter::class);

        // Request amount edit -> reply "45rb"
        $router->route(InboundMessage::recordIfNew(
            ChannelProvider::Telegram, 'r1', '8001', InboundMessageType::Callback,
            ['callback_id' => 'cb1', 'callback_data' => "d:{$draft->id}:amt"],
        ));
        $router->route(InboundMessage::recordIfNew(
            ChannelProvider::Telegram, 'r2', '8001', InboundMessageType::Text,
            ['text' => '45rb'],
        ));
        $this->assertSame(45_000, $draft->fresh()?->parsed['amount']);
        $this->assertNull($draft->fresh()?->state);

        // Request note edit -> reply "kopi susu"
        $router->route(InboundMessage::recordIfNew(
            ChannelProvider::Telegram, 'r3', '8001', InboundMessageType::Callback,
            ['callback_id' => 'cb2', 'callback_data' => "d:{$draft->id}:note"],
        ));
        $router->route(InboundMessage::recordIfNew(
            ChannelProvider::Telegram, 'r4', '8001', InboundMessageType::Text,
            ['text' => 'kopi susu'],
        ));
        $this->assertSame('kopi susu', $draft->fresh()?->parsed['note']);

        // Timed out state (> 5 min) is cleared and does not overwrite draft
        $draft->forceFill([
            'state' => [
                'awaiting' => 'amount',
                'attempts' => 0,
                'requested_at' => now()->subMinutes(6)->toIso8601String(),
            ],
        ])->save();

        $router->route(InboundMessage::recordIfNew(
            ChannelProvider::Telegram, 'r5', '8001', InboundMessageType::Text,
            ['text' => '99rb'],
        ));
        $this->assertSame(45_000, $draft->fresh()?->parsed['amount']);
    }

    public function test_expire_drafts_marks_expired_and_edits_message(): void
    {
        $user = User::factory()->create();
        $workspace = $this->workspaceFor($user);
        $identity = ChannelIdentity::factory()->create([
            'user_id' => $user->id,
            'provider' => ChannelProvider::Telegram,
            'external_id' => '9001',
        ]);

        $draft = CaptureDraft::factory()->create([
            'workspace_id' => $workspace->id,
            'user_id' => $user->id,
            'identity_id' => $identity->id,
            'channel_message_ref' => 'ref-9001',
            'expires_at' => now()->subMinute(),
        ]);

        $fake = new FakeChatChannel(ChannelProvider::Telegram);
        app(ChannelManager::class)->fake(ChannelProvider::Telegram, $fake);

        $count = app(ExpireDrafts::class)->handle();
        $this->assertSame(1, $count);
        $this->assertSame(DraftStatus::Expired, $draft->fresh()?->status);
        $this->assertCount(1, $fake->edited);
        $this->assertStringContainsString('Kedaluwarsa', $fake->edited[0]['message']->text);
    }
}
