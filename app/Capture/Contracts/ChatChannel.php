<?php

namespace App\Capture\Contracts;

use App\Capture\DTO\DownloadedMedia;
use App\Capture\DTO\InboundMessageDto;
use App\Capture\DTO\OutboundMessage;
use App\Enums\ChannelProvider;
use Illuminate\Http\Request;

interface ChatChannel
{
    public function provider(): ChannelProvider;

    public function verify(Request $request): bool;

    /**
     * @return list<InboundMessageDto>
     */
    public function parse(Request $request): array;

    public function send(OutboundMessage $message): ?string;

    public function edit(string $messageRef, OutboundMessage $message): void;

    public function answerCallback(string $callbackId, ?string $text = null): void;

    public function downloadMedia(string $mediaRef): DownloadedMedia;

    public function typing(string $chatId): void;
}
