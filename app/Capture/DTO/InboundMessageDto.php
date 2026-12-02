<?php

namespace App\Capture\DTO;

use App\Enums\ChannelProvider;
use App\Enums\InboundMessageType;

final readonly class InboundMessageDto
{
    /**
     * @param  array<string, mixed>  $rawPayload
     */
    public function __construct(
        public ChannelProvider $provider,
        public string $providerMessageId,
        public string $externalChatId,
        public ?string $externalUsername,
        public InboundMessageType $type,
        public ?string $text = null,
        public ?string $callbackData = null,
        public ?string $callbackId = null,
        public ?string $mediaRef = null,
        public ?string $replyToRef = null,
        public array $rawPayload = [],
    ) {}
}
