<?php

namespace App\Capture\DTO;

final readonly class OutboundMessage
{
    /**
     * @param  list<Button>  $buttons
     */
    public function __construct(
        public string $chatId,
        public string $text,
        public array $buttons = [],
        public ?string $replyToMessageId = null,
        public string $parseMode = 'HTML',
    ) {}
}
