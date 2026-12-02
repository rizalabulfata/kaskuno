<?php

namespace Tests\Concerns;

use App\Capture\Contracts\ChatChannel;
use App\Capture\DTO\DownloadedMedia;
use App\Capture\DTO\OutboundMessage;
use App\Enums\ChannelProvider;
use Illuminate\Http\Request;

class FakeChatChannel implements ChatChannel
{
    /** @var list<OutboundMessage> */
    public array $sent = [];

    /** @var list<array{ref: string, message: OutboundMessage}> */
    public array $edited = [];

    /** @var list<array{id: string, text: string|null}> */
    public array $answeredCallbacks = [];

    public int $nextMessageId = 100;

    public function __construct(
        private readonly ChannelProvider $provider = ChannelProvider::Telegram,
    ) {}

    public function provider(): ChannelProvider
    {
        return $this->provider;
    }

    public function verify(Request $request): bool
    {
        return true;
    }

    public function parse(Request $request): array
    {
        return [];
    }

    public function send(OutboundMessage $message): ?string
    {
        $this->sent[] = $message;
        $this->nextMessageId++;

        return (string) $this->nextMessageId;
    }

    public function edit(string $messageRef, OutboundMessage $message): void
    {
        $this->edited[] = ['ref' => $messageRef, 'message' => $message];
    }

    public function answerCallback(string $callbackId, ?string $text = null): void
    {
        $this->answeredCallbacks[] = ['id' => $callbackId, 'text' => $text];
    }

    public function downloadMedia(string $mediaRef): DownloadedMedia
    {
        return new DownloadedMedia('fake-bytes', 'image/jpeg', 'receipt.jpg');
    }

    public function typing(string $chatId): void {}
}
