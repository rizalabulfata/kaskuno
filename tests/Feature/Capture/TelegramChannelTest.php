<?php

namespace Tests\Feature\Capture;

use App\Capture\Channels\TelegramChannel;
use App\Capture\DTO\Button;
use App\Capture\DTO\OutboundMessage;
use App\Enums\InboundMessageType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class TelegramChannelTest extends TestCase
{
    public function test_verify_validates_secret_token_header(): void
    {
        config(['services.telegram.webhook_secret' => 'my-secret']);
        $channel = new TelegramChannel;

        $good = Request::create('/webhooks/telegram', 'POST', server: [
            'HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN' => 'my-secret',
        ]);
        $bad = Request::create('/webhooks/telegram', 'POST', server: [
            'HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN' => 'wrong',
        ]);

        $this->assertTrue($channel->verify($good));
        $this->assertFalse($channel->verify($bad));
    }

    public function test_parse_text_photo_and_callback_query(): void
    {
        $channel = new TelegramChannel;

        $photoReq = Request::create('/webhooks/telegram', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], json_encode([
            'update_id' => 10,
            'message' => [
                'message_id' => 55,
                'chat' => ['id' => 999],
                'from' => ['username' => 'budi'],
                'photo' => [
                    ['file_id' => 'small_id'],
                    ['file_id' => 'large_id'],
                ],
            ],
        ], JSON_THROW_ON_ERROR));

        $parsed = $channel->parse($photoReq);
        $this->assertCount(1, $parsed);
        $this->assertSame(InboundMessageType::Image, $parsed[0]->type);
        $this->assertSame('large_id', $parsed[0]->mediaRef);

        $cbReq = Request::create('/webhooks/telegram', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], json_encode([
            'update_id' => 11,
            'callback_query' => [
                'id' => 'cb123',
                'data' => 'd:1:ok',
                'from' => ['id' => 999, 'username' => 'budi'],
                'message' => ['message_id' => 56, 'chat' => ['id' => 999]],
            ],
        ], JSON_THROW_ON_ERROR));

        $cbParsed = $channel->parse($cbReq);
        $this->assertCount(1, $cbParsed);
        $this->assertSame(InboundMessageType::Callback, $cbParsed[0]->type);
        $this->assertSame('d:1:ok', $cbParsed[0]->callbackData);
    }

    public function test_send_uses_http_client_and_rejects_oversized_callback_data(): void
    {
        config(['services.telegram.token' => 'bot-token']);
        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 77]]),
        ]);

        $channel = new TelegramChannel;
        $ref = $channel->send(new OutboundMessage(
            chatId: '999',
            text: 'Halo <b>KasKuno</b>',
            buttons: [new Button('Simpan', 'd:1:ok')],
        ));

        $this->assertSame('77', $ref);
        $this->assertSame('&lt;b&gt;x&lt;/b&gt;', TelegramChannel::escapeHtml('<b>x</b>'));

        $this->expectException(RuntimeException::class);
        $channel->send(new OutboundMessage(
            chatId: '999',
            text: 'Too long',
            buttons: [new Button('Bad', str_repeat('a', 65))],
        ));
    }
}
