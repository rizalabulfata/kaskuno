<?php

namespace Tests\Feature\Capture;

use App\Actions\Capture\CreateLinkCode;
use App\Actions\Categories\SeedDefaultCategories;
use App\Enums\ChannelProvider;
use App\Models\Account;
use App\Models\CaptureDraft;
use App\Models\ChannelIdentity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreatesWorkspaces;
use Tests\TestCase;

class CaptureE2eTest extends TestCase
{
    use CreatesWorkspaces;
    use RefreshDatabase;

    public function test_end_to_end_telegram_link_text_confirm_and_whatsapp_button_flows(): void
    {
        config([
            'services.telegram.token' => 'tg-token',
            'services.telegram.webhook_secret' => 'tg-secret',
            'services.whatsapp.access_token' => 'wa-token',
            'services.whatsapp.phone_number_id' => 'wa-phone',
            'services.whatsapp.app_secret' => 'wa-secret',
        ]);

        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 501]]),
            'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.900']]]),
        ]);

        $user = User::factory()->create();
        $workspace = $this->workspaceFor($user);
        $account = Account::factory()->for($workspace)->for($user)->create([
            'name' => 'GoPay',
            'balance' => 100_000,
        ]);
        app(SeedDefaultCategories::class)->handle($workspace, $user);

        // 1. Link Telegram via webhook /start CODE
        $link = app(CreateLinkCode::class)->handle($user, ChannelProvider::Telegram);
        $this->postJson('/webhooks/telegram', [
            'update_id' => 1,
            'message' => [
                'message_id' => 10,
                'chat' => ['id' => 4242],
                'from' => ['username' => 'e2euser'],
                'text' => '/start '.$link['code'],
            ],
        ], ['X-Telegram-Bot-Api-Secret-Token' => 'tg-secret'])->assertOk();

        $this->assertDatabaseHas('channel_identities', [
            'user_id' => $user->id,
            'provider' => 'telegram',
            'external_id' => '4242',
        ]);

        // 2. Send text "kopi 20rb" via webhook -> draft created
        $this->postJson('/webhooks/telegram', [
            'update_id' => 2,
            'message' => [
                'message_id' => 11,
                'chat' => ['id' => 4242],
                'text' => 'kopi 20rb',
            ],
        ], ['X-Telegram-Bot-Api-Secret-Token' => 'tg-secret'])->assertOk();

        $draft = CaptureDraft::query()->firstOrFail();

        // 3. Confirm via Telegram callback
        $this->postJson('/webhooks/telegram', [
            'update_id' => 3,
            'callback_query' => [
                'id' => 'cb-e2e',
                'data' => "d:{$draft->id}:ok",
                'from' => ['id' => 4242],
                'message' => ['message_id' => 501, 'chat' => ['id' => 4242]],
            ],
        ], ['X-Telegram-Bot-Api-Secret-Token' => 'tg-secret'])->assertOk();

        $this->assertSame(80_000, $account->fresh()?->balance);

        // 4. WhatsApp button reply flow
        $waIdentity = ChannelIdentity::factory()->whatsapp()->create([
            'user_id' => $user->id,
            'external_id' => '628111222333',
            'default_workspace_id' => $workspace->id,
        ]);

        $waBody1 = json_encode([
            'entry' => [[
                'changes' => [[
                    'value' => [
                        'messages' => [[
                            'id' => 'wamid.1',
                            'from' => $waIdentity->external_id,
                            'type' => 'text',
                            'text' => ['body' => 'bakso 15rb'],
                        ]],
                    ],
                ]],
            ]],
        ], JSON_THROW_ON_ERROR);

        $this->call('POST', '/webhooks/whatsapp', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $waBody1, 'wa-secret'),
        ], $waBody1)->assertOk();

        $waDraft = CaptureDraft::query()->latest('id')->firstOrFail();

        $waBody2 = json_encode([
            'entry' => [[
                'changes' => [[
                    'value' => [
                        'messages' => [[
                            'id' => 'wamid.2',
                            'from' => $waIdentity->external_id,
                            'type' => 'interactive',
                            'interactive' => [
                                'type' => 'button_reply',
                                'button_reply' => ['id' => "d:{$waDraft->id}:ok", 'title' => 'Simpan'],
                            ],
                        ]],
                    ],
                ]],
            ]],
        ], JSON_THROW_ON_ERROR);

        $this->call('POST', '/webhooks/whatsapp', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $waBody2, 'wa-secret'),
        ], $waBody2)->assertOk();

        $this->assertSame(65_000, $account->fresh()?->balance);
    }
}
