<?php

namespace Tests\Feature\Capture;

use App\Jobs\ProcessInboundMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class WebhookControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_telegram_webhook_rejects_bad_secret_and_deduplicates_deliveries(): void
    {
        Queue::fake();
        config(['services.telegram.webhook_secret' => 'tg-secret']);

        $payload = [
            'update_id' => 9001,
            'message' => [
                'message_id' => 701,
                'chat' => ['id' => 12345],
                'from' => ['username' => 'tester'],
                'text' => 'kopi 20rb',
            ],
        ];

        $this->postJson('/webhooks/telegram', $payload, [
            'X-Telegram-Bot-Api-Secret-Token' => 'wrong',
        ])->assertForbidden();

        $this->postJson('/webhooks/telegram', $payload, [
            'X-Telegram-Bot-Api-Secret-Token' => 'tg-secret',
        ])->assertOk();

        $this->postJson('/webhooks/telegram', $payload, [
            'X-Telegram-Bot-Api-Secret-Token' => 'tg-secret',
        ])->assertOk();

        $this->assertDatabaseCount('inbound_messages', 1);
        Queue::assertPushed(ProcessInboundMessage::class, 1);
    }

    public function test_whatsapp_get_challenge_and_feature_flag(): void
    {
        config(['services.whatsapp.verify_token' => 'verify-me']);

        $this->get('/webhooks/whatsapp?hub.mode=subscribe&hub.verify_token=verify-me&hub.challenge=123456')
            ->assertOk()
            ->assertSee('123456');

        $this->get('/webhooks/whatsapp?hub.mode=subscribe&hub.verify_token=nope&hub.challenge=123456')
            ->assertForbidden();

        config(['capture.enabled' => false]);
        $this->postJson('/webhooks/telegram', [])->assertNotFound();
    }
}
