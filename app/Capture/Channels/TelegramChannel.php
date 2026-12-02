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

class TelegramChannel implements ChatChannel
{
    public function provider(): ChannelProvider
    {
        return ChannelProvider::Telegram;
    }

    public function verify(Request $request): bool
    {
        $secret = (string) config('services.telegram.webhook_secret', '');
        if ($secret === '') {
            return false;
        }

        $header = (string) $request->header('X-Telegram-Bot-Api-Secret-Token', '');

        return $header !== '' && hash_equals($secret, $header);
    }

    public function parse(Request $request): array
    {
        /** @var array<string, mixed> $payload */
        $payload = $request->json()->all();
        $updateId = isset($payload['update_id']) ? (string) $payload['update_id'] : null;

        if (is_array($payload['callback_query'] ?? null)) {
            $cb = $payload['callback_query'];
            $message = is_array($cb['message'] ?? null) ? $cb['message'] : [];
            $chat = is_array($message['chat'] ?? null) ? $message['chat'] : [];
            $from = is_array($cb['from'] ?? null) ? $cb['from'] : [];

            $chatId = (string) ($chat['id'] ?? $from['id'] ?? '');
            if ($chatId === '') {
                return [];
            }

            return [
                new InboundMessageDto(
                    provider: ChannelProvider::Telegram,
                    providerMessageId: $updateId !== null ? "cb:{$updateId}" : 'cb:'.(string) ($cb['id'] ?? ''),
                    externalChatId: $chatId,
                    externalUsername: isset($from['username']) ? (string) $from['username'] : null,
                    type: InboundMessageType::Callback,
                    text: null,
                    callbackData: isset($cb['data']) ? (string) $cb['data'] : null,
                    callbackId: isset($cb['id']) ? (string) $cb['id'] : null,
                    mediaRef: null,
                    replyToRef: isset($message['message_id']) ? (string) $message['message_id'] : null,
                    rawPayload: ['update_id' => $updateId, 'callback_query_id' => $cb['id'] ?? null],
                ),
            ];
        }

        $message = $payload['message'] ?? null;
        if (! is_array($message)) {
            return [];
        }

        $chat = is_array($message['chat'] ?? null) ? $message['chat'] : [];
        $from = is_array($message['from'] ?? null) ? $message['from'] : [];
        $chatId = (string) ($chat['id'] ?? $from['id'] ?? '');
        $messageId = (string) ($message['message_id'] ?? $updateId ?? '');

        if ($chatId === '' || $messageId === '') {
            return [];
        }

        $username = isset($from['username']) ? (string) $from['username'] : null;
        $replyToRef = isset($message['message_id']) ? (string) $message['message_id'] : null;

        if (is_array($message['photo'] ?? null) && count($message['photo']) > 0) {
            $photos = $message['photo'];
            $largest = end($photos);
            $fileId = is_array($largest) ? (string) ($largest['file_id'] ?? '') : '';

            return [
                new InboundMessageDto(
                    provider: ChannelProvider::Telegram,
                    providerMessageId: "msg:{$messageId}",
                    externalChatId: $chatId,
                    externalUsername: $username,
                    type: $fileId !== '' ? InboundMessageType::Image : InboundMessageType::Unsupported,
                    text: isset($message['caption']) ? (string) $message['caption'] : null,
                    mediaRef: $fileId !== '' ? $fileId : null,
                    replyToRef: $replyToRef,
                    rawPayload: ['message_id' => $messageId, 'kind' => 'photo'],
                ),
            ];
        }

        if (is_array($message['document'] ?? null)) {
            $doc = $message['document'];
            $mime = (string) ($doc['mime_type'] ?? '');
            $fileId = (string) ($doc['file_id'] ?? '');
            if (str_starts_with($mime, 'image/') && $fileId !== '') {
                return [
                    new InboundMessageDto(
                        provider: ChannelProvider::Telegram,
                        providerMessageId: "msg:{$messageId}",
                        externalChatId: $chatId,
                        externalUsername: $username,
                        type: InboundMessageType::Image,
                        text: isset($message['caption']) ? (string) $message['caption'] : null,
                        mediaRef: $fileId,
                        replyToRef: $replyToRef,
                        rawPayload: ['message_id' => $messageId, 'kind' => 'document'],
                    ),
                ];
            }
        }

        if (isset($message['text']) && is_string($message['text'])) {
            $text = trim($message['text']);
            $isCommand = str_starts_with($text, '/');

            return [
                new InboundMessageDto(
                    provider: ChannelProvider::Telegram,
                    providerMessageId: "msg:{$messageId}",
                    externalChatId: $chatId,
                    externalUsername: $username,
                    type: $isCommand ? InboundMessageType::Command : InboundMessageType::Text,
                    text: $text,
                    replyToRef: $replyToRef,
                    rawPayload: ['message_id' => $messageId, 'kind' => $isCommand ? 'command' : 'text'],
                ),
            ];
        }

        return [
            new InboundMessageDto(
                provider: ChannelProvider::Telegram,
                providerMessageId: "msg:{$messageId}",
                externalChatId: $chatId,
                externalUsername: $username,
                type: InboundMessageType::Unsupported,
                replyToRef: $replyToRef,
                rawPayload: ['message_id' => $messageId, 'kind' => 'unsupported'],
            ),
        ];
    }

    public function send(OutboundMessage $message): ?string
    {
        $body = [
            'chat_id' => $message->chatId,
            'text' => $message->text,
            'parse_mode' => $message->parseMode,
        ];

        if ($message->replyToMessageId !== null) {
            $body['reply_to_message_id'] = (int) $message->replyToMessageId;
        }

        $keyboard = $this->buildInlineKeyboard($message->buttons);
        if ($keyboard !== []) {
            $body['reply_markup'] = ['inline_keyboard' => $keyboard];
        }

        $response = $this->api()->post('sendMessage', $body)->throw();

        $messageId = $response->json('result.message_id');

        return $messageId !== null ? (string) $messageId : null;
    }

    public function edit(string $messageRef, OutboundMessage $message): void
    {
        $body = [
            'chat_id' => $message->chatId,
            'message_id' => (int) $messageRef,
            'text' => $message->text,
            'parse_mode' => $message->parseMode,
        ];

        $keyboard = $this->buildInlineKeyboard($message->buttons);
        $body['reply_markup'] = $keyboard !== [] ? ['inline_keyboard' => $keyboard] : ['inline_keyboard' => []];

        $this->api()->post('editMessageText', $body)->throw();
    }

    public function answerCallback(string $callbackId, ?string $text = null): void
    {
        $body = ['callback_query_id' => $callbackId];
        if ($text !== null && $text !== '') {
            $body['text'] = $text;
        }

        $this->api()->post('answerCallbackQuery', $body)->throw();
    }

    public function downloadMedia(string $mediaRef): DownloadedMedia
    {
        $info = $this->api()->get('getFile', ['file_id' => $mediaRef])->throw();
        $filePath = (string) $info->json('result.file_path', '');

        if ($filePath === '' || str_contains($filePath, '..')) {
            throw new RuntimeException('Invalid Telegram file_path returned.');
        }

        $token = $this->token();
        $url = "https://api.telegram.org/file/bot{$token}/".ltrim($filePath, '/');
        $parsedHost = parse_url($url, PHP_URL_HOST);
        if ($parsedHost !== 'api.telegram.org') {
            throw new RuntimeException('Blocked non-Telegram media download host.');
        }

        $fileResponse = Http::timeout(15)->retry(2, 200)->get($url)->throw();

        return new DownloadedMedia(
            bytes: $fileResponse->body(),
            mime: (string) ($fileResponse->header('Content-Type') ?: 'application/octet-stream'),
            filename: basename($filePath),
        );
    }

    public function typing(string $chatId): void
    {
        $this->api()->post('sendChatAction', [
            'chat_id' => $chatId,
            'action' => 'typing',
        ]);
    }

    public static function escapeHtml(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * @param  list<Button>  $buttons
     * @return list<list<array{text: string, callback_data: string}>>
     */
    private function buildInlineKeyboard(array $buttons): array
    {
        if ($buttons === []) {
            return [];
        }

        $rows = [];
        $currentRow = [];
        foreach ($buttons as $button) {
            if (strlen($button->callbackData) > 64) {
                throw new RuntimeException("Telegram callback_data exceeds 64 bytes: {$button->callbackData}");
            }
            $currentRow[] = [
                'text' => $button->label,
                'callback_data' => $button->callbackData,
            ];
            if (count($currentRow) === 2) {
                $rows[] = $currentRow;
                $currentRow = [];
            }
        }

        if ($currentRow !== []) {
            $rows[] = $currentRow;
        }

        return $rows;
    }

    private function api(): PendingRequest
    {
        $token = $this->token();

        return Http::baseUrl("https://api.telegram.org/bot{$token}")
            ->timeout(10)
            ->retry(2, 250);
    }

    private function token(): string
    {
        $token = (string) config('services.telegram.token', '');
        if ($token === '') {
            throw new RuntimeException('Telegram bot token is not configured.');
        }

        return $token;
    }
}
