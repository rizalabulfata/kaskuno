<?php

namespace Tests\Feature\Capture;

use App\Capture\Channels\WhatsAppChannel;
use App\Capture\DTO\Button;
use App\Capture\DTO\OutboundMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppChannelTest extends TestCase
{
    public function test_verify_validates_hmac_sha256_signature(): void
    {
        config(['services.whatsapp.app_secret' => 'wa-secret']);
        $channel = new WhatsAppChannel;
        $body = '{"entry":[]}';
        $sig = 'sha256='.hash_hmac('sha256', $body, 'wa-secret');

        $good = Request::create('/webhooks/whatsapp', 'POST', [], [], [], [
            'HTTP_X_HUB_SIGNATURE_256' => $sig,
        ], $body);
        $bad = Request::create('/webhooks/whatsapp', 'POST', [], [], [], [
            'HTTP_X_HUB_SIGNATURE_256' => 'sha256=invalid',
        ], $body);

        $this->assertTrue($channel->verify($good));
        $this->assertFalse($channel->verify($bad));
    }

    public function test_send_switches_to_list_when_buttons_exceed_three(): void
    {
        config([
            'services.whatsapp.access_token' => 'wa-token',
            'services.whatsapp.phone_number_id' => '123456',
        ]);

        Http::fake([
            'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.1']]]),
        ]);

        $channel = new WhatsAppChannel;
        $channel->send(new OutboundMessage(
            chatId: '62812345',
            text: 'Pilih kategori:',
            buttons: [
                new Button('A', 'd:1:cat:1'),
                new Button('B', 'd:1:cat:2'),
                new Button('C', 'd:1:cat:3'),
                new Button('D', 'd:1:cat:4'),
            ],
        ));

        Http::assertSent(function ($request): bool {
            $data = $request->data();

            return ($data['interactive']['type'] ?? null) === 'list'
                && count($data['interactive']['action']['sections'][0]['rows'] ?? []) === 4;
        });
    }
}
