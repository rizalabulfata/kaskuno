<?php

namespace App\Capture\Channels;

use App\Capture\Contracts\ChatChannel;
use App\Capture\DTO\Button;
use App\Capture\DTO\DownloadedMedia;
use App\Capture\DTO\InboundMessageDto;
use App\Capture\DTO\OutboundMessage;
use App\Enums\ChannelProvider;
use App\Enums\InboundMessageType;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class WhatsAppChannel implements ChatChannel
{
    public function provider(): ChannelProvider
    {
        return ChannelProvider::Whatsapp;
    }

    public function verify(Request $request): bool
    {
        $secret = (string) config('services.whatsapp.app_secret', '');
        if ($secret === '') {
            return false;
        }

        $header = (string) $request->header('X-Hub-Signature-256', '');
        if (! str_starts_with($header, 'sha256=')) {
            return false;
        }

        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);

        return hash_equals($expected, $header);
    }

    public function parse(Request $request): array
    {
        /** @var array<string, mixed> $payload */
        $payload = $request->json()->all();
        $entries = is_array($payload['entry'] ?? null) ? $payload['entry'] : [];
        $results = [];

        foreach ($entries as $entry) {
            if (! is_array($entry)) {
                continue;
            }
            $changes = is_array($entry['changes'] ?? null) ? $entry['changes'] : [];
            foreach ($changes as $change) {
                if (! is_array($change)) {
                    continue;
                }
                $value = is_array($change['value'] ?? null) ? $change['value'] : [];
                $messages = is_array($value['messages'] ?? null) ? $value['messages'] : [];
                foreach ($messages as $message) {
                    if (! is_array($message)) {
                        continue;
                    }
                    $dto = $this->parseMessage($message);
                    if ($dto !== null) {
                        $results[] = $dto;
                    }
                }
            }
        }

        return $results;
    }

    public function send(OutboundMessage $message): ?string
    {
        $phoneNumberId = $this->phoneNumberId();
        $body = $this->buildSendPayload($message);

        $response = $this->api()
            ->post("{$phoneNumberId}/messages", $body)
            ->throw();

        $id = $response->json('messages.0.id');

        return $id !== null ? (string) $id : null;
    }

    public function edit(string $messageRef, OutboundMessage $message): void
    {
        // WhatsApp Cloud API does not support editing interactive messages; send an updated reply instead.
        $this->send($message);
    }

    public function answerCallback(string $callbackId, ?string $text = null): void
    {
        // WhatsApp interactive replies do not require callback acknowledgment.
    }

    public function downloadMedia(string $mediaRef): DownloadedMedia
    {
        $meta = $this->api()->get($mediaRef)->throw();
        $url = (string) $meta->json('url', '');
        $mime = (string) $meta->json('mime_type', 'application/octet-stream');

        if ($url === '') {
            throw new RuntimeException('WhatsApp media metadata missing URL.');
        }

        $host = (string) parse_url($url, PHP_URL_HOST);
        $allowedHost = $host === 'lookaside.fbsbx.com' || str_ends_with($host, '.fbsbx.com') || str_ends_with($host, '.whatsapp.net');
        if (! $allowedHost) {
            throw new RuntimeException("Blocked untrusted WhatsApp media host [{$host}].");
        }

        $token = $this->accessToken();
        $fileResponse = Http::withToken($token)->timeout(15)->retry(2, 200)->get($url)->throw();

        return new DownloadedMedia(
            bytes: $fileResponse->body(),
            mime: $mime,
            filename: null,
        );
    }

    public function typing(string $chatId): void
    {
        // No-op for WhatsApp Cloud API.
    }

    /**
     * @param  array<string, mixed>  $message
     */
    private function parseMessage(array $message): ?InboundMessageDto
    {
        $messageId = (string) ($message['id'] ?? '');
        $from = (string) ($message['from'] ?? '');
        $type = (string) ($message['type'] ?? '');

        if ($messageId === '' || $from === '') {
            return null;
        }

        if ($type === 'text') {
            $text = trim((string) ($message['text']['body'] ?? ''));
            $isCommand = $this->looksLikeCommand($text);

            return new InboundMessageDto(
                provider: ChannelProvider::Whatsapp,
                providerMessageId: $messageId,
                externalChatId: $from,
                externalUsername: null,
                type: $isCommand ? InboundMessageType::Command : InboundMessageType::Text,
                text: $text,
                replyToRef: $messageId,
                rawPayload: ['id' => $messageId, 'type' => 'text'],
            );
        }

        if ($type === 'image') {
            $mediaId = (string) ($message['image']['id'] ?? '');
            $caption = isset($message['image']['caption']) ? (string) $message['image']['caption'] : null;

            return new InboundMessageDto(
                provider: ChannelProvider::Whatsapp,
                providerMessageId: $messageId,
                externalChatId: $from,
                externalUsername: null,
                type: $mediaId !== '' ? InboundMessageType::Image : InboundMessageType::Unsupported,
                text: $caption,
                mediaRef: $mediaId !== '' ? $mediaId : null,
                replyToRef: $messageId,
                rawPayload: ['id' => $messageId, 'type' => 'image'],
            );
        }

        if ($type === 'interactive' && is_array($message['interactive'] ?? null)) {
            $interactive = $message['interactive'];
            $replyId = $interactive['button_reply']['id'] ?? $interactive['list_reply']['id'] ?? null;

            return new InboundMessageDto(
                provider: ChannelProvider::Whatsapp,
                providerMessageId: $messageId,
                externalChatId: $from,
                externalUsername: null,
                type: InboundMessageType::Callback,
                callbackData: $replyId !== null ? (string) $replyId : null,
                callbackId: $messageId,
                replyToRef: $messageId,
                rawPayload: ['id' => $messageId, 'type' => 'interactive'],
            );
        }

        return new InboundMessageDto(
            provider: ChannelProvider::Whatsapp,
            providerMessageId: $messageId,
            externalChatId: $from,
            externalUsername: null,
            type: InboundMessageType::Unsupported,
            replyToRef: $messageId,
            rawPayload: ['id' => $messageId, 'type' => $type],
        );
    }

    private function looksLikeCommand(string $text): bool
    {
        if (str_starts_with($text, '/')) {
            return true;
        }

        $normalized = mb_strtolower($text);
        if (str_starts_with($normalized, 'link ')) {
            return true;
        }

        return in_array($normalized, [
            'bantuan',
            'help',
            'saldo',
            'hari ini',
            'hariini',
            'minggu',
            'budget',
            'anggaran',
            'akun',
            'hutang',
            'undo',
            'ws',
            'putus',
            'batal',
        ], true);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSendPayload(OutboundMessage $message): array
    {
        $base = [
            'messaging_product' => 'whatsapp',
            'to' => $message->chatId,
        ];

        $buttons = $message->buttons;
        if ($buttons === []) {
            return [
                ...$base,
                'type' => 'text',
                'text' => ['body' => strip_tags($message->text)],
            ];
        }

        $plainText = strip_tags($message->text);

        if (count($buttons) <= 3) {
            return [
                ...$base,
                'type' => 'interactive',
                'interactive' => [
                    'type' => 'button',
                    'body' => ['text' => $plainText],
                    'action' => [
                        'buttons' => array_map(
                            fn (Button $btn): array => [
                                'type' => 'reply',
                                'reply' => [
                                    'id' => $btn->callbackData,
                                    'title' => mb_substr($btn->label, 0, 20),
                                ],
                            ],
                            $buttons,
                        ),
                    ],
                ],
            ];
        }

        $rows = array_map(
            fn (Button $btn): array => array_filter([
                'id' => $btn->callbackData,
                'title' => mb_substr($btn->label, 0, 24),
                'description' => $btn->description !== null ? mb_substr($btn->description, 0, 72) : null,
            ], fn (mixed $v): bool => $v !== null),
            array_slice($buttons, 0, 10),
        );

        return [
            ...$base,
            'type' => 'interactive',
            'interactive' => [
                'type' => 'list',
                'body' => ['text' => $plainText],
                'action' => [
                    'button' => 'Pilih',
                    'sections' => [
                        [
                            'title' => 'Pilihan',
                            'rows' => $rows,
                        ],
                    ],
                ],
            ],
        ];
    }

    private function api(): PendingRequest
    {
        $version = (string) config('services.whatsapp.api_version', 'v21.0');

        return Http::baseUrl("https://graph.facebook.com/{$version}")
            ->withToken($this->accessToken())
            ->timeout(10)
            ->retry(2, 250);
    }

    private function accessToken(): string
    {
        $token = (string) config('services.whatsapp.access_token', '');
        if ($token === '') {
            throw new RuntimeException('WhatsApp access token is not configured.');
        }

        return $token;
    }

    private function phoneNumberId(): string
    {
        $id = (string) config('services.whatsapp.phone_number_id', '');
        if ($id === '') {
            throw new RuntimeException('WhatsApp phone_number_id is not configured.');
        }

        return $id;
    }
}
