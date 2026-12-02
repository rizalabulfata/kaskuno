<?php

namespace Tests\Feature\Capture;

use App\Actions\Capture\CreateLinkCode;
use App\Capture\ChannelManager;
use App\Capture\MessageRouter;
use App\Enums\ChannelProvider;
use App\Enums\InboundMessageStatus;
use App\Enums\InboundMessageType;
use App\Models\ChannelIdentity;
use App\Models\InboundMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWorkspaces;
use Tests\Concerns\FakeChatChannel;
use Tests\TestCase;

class AccountLinkingTest extends TestCase
{
    use CreatesWorkspaces;
    use RefreshDatabase;

    public function test_user_can_generate_link_code_link_via_bot_and_unlink(): void
    {
        $user = User::factory()->create();
        $this->workspaceFor($user);

        $fakeTelegram = new FakeChatChannel(ChannelProvider::Telegram);
        app(ChannelManager::class)->fake(ChannelProvider::Telegram, $fakeTelegram);

        $generated = app(CreateLinkCode::class)->handle($user, ChannelProvider::Telegram);

        $msg = InboundMessage::recordIfNew(
            ChannelProvider::Telegram,
            'msg:1',
            '777888',
            InboundMessageType::Command,
            ['text' => '/start '.$generated['code'], 'username' => 'rizal'],
        );
        $this->assertNotNull($msg);

        app(MessageRouter::class)->route($msg);

        $this->assertDatabaseHas('channel_identities', [
            'user_id' => $user->id,
            'provider' => 'telegram',
            'external_id' => '777888',
        ]);
        $this->assertStringContainsString('Terhubung', $fakeTelegram->sent[0]->text);

        // Reuse by another user or same user with used code fails
        $msg2 = InboundMessage::recordIfNew(
            ChannelProvider::Telegram,
            'msg:2',
            '999000',
            InboundMessageType::Command,
            ['text' => '/start '.$generated['code']],
        );
        $this->assertNotNull($msg2);
        app(MessageRouter::class)->route($msg2);
        $this->assertDatabaseMissing('channel_identities', ['external_id' => '999000']);
        $this->assertStringContainsString('tidak valid', $fakeTelegram->sent[1]->text);

        // Unlink via /putus
        $unlinkMsg = InboundMessage::recordIfNew(
            ChannelProvider::Telegram,
            'msg:3',
            '777888',
            InboundMessageType::Command,
            ['text' => '/putus'],
        );
        $this->assertNotNull($unlinkMsg);
        app(MessageRouter::class)->route($unlinkMsg);
        $this->assertDatabaseMissing('channel_identities', ['external_id' => '777888']);
    }

    public function test_unknown_sender_receives_rate_limited_onboarding_and_no_draft(): void
    {
        $fakeTelegram = new FakeChatChannel(ChannelProvider::Telegram);
        app(ChannelManager::class)->fake(ChannelProvider::Telegram, $fakeTelegram);

        $m1 = InboundMessage::recordIfNew(ChannelProvider::Telegram, 'u1', '555', InboundMessageType::Text, ['text' => 'kopi 20rb']);
        $m2 = InboundMessage::recordIfNew(ChannelProvider::Telegram, 'u2', '555', InboundMessageType::Text, ['text' => 'bakso 15rb']);
        $this->assertNotNull($m1);
        $this->assertNotNull($m2);

        $router = app(MessageRouter::class);
        $router->route($m1);
        $router->route($m2);

        $this->assertCount(1, $fakeTelegram->sent);
        $this->assertSame(InboundMessageStatus::Ignored, $m1->fresh()?->status);
        $this->assertDatabaseCount('capture_drafts', 0);
    }

    public function test_settings_channels_page_renders_and_generates_code(): void
    {
        $user = User::factory()->create();
        $this->workspaceFor($user);

        $this->actingAs($user)
            ->get('/settings/channels')
            ->assertOk();

        $this->actingAs($user)
            ->post('/settings/channels/code', ['provider' => 'telegram'])
            ->assertRedirect()
            ->assertSessionHas('link_code');
    }

    public function test_relinking_same_chat_to_another_user_is_refused(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $this->workspaceFor($userA);
        $this->workspaceFor($userB);

        ChannelIdentity::factory()->create([
            'user_id' => $userA->id,
            'provider' => ChannelProvider::Telegram,
            'external_id' => 'shared-chat',
        ]);

        $fakeTelegram = new FakeChatChannel(ChannelProvider::Telegram);
        app(ChannelManager::class)->fake(ChannelProvider::Telegram, $fakeTelegram);

        $codeB = app(CreateLinkCode::class)->handle($userB, ChannelProvider::Telegram);
        $msg = InboundMessage::recordIfNew(
            ChannelProvider::Telegram,
            'msg:conflict',
            'shared-chat',
            InboundMessageType::Command,
            ['text' => '/start '.$codeB['code']],
        );
        $this->assertNotNull($msg);

        app(MessageRouter::class)->route($msg);

        $this->assertDatabaseHas('channel_identities', [
            'user_id' => $userA->id,
            'external_id' => 'shared-chat',
        ]);
        $this->assertStringContainsString('pengguna KasKuno lain', $fakeTelegram->sent[0]->text);
    }
}
