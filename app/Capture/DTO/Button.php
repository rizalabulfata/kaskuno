<?php

namespace App\Capture\DTO;

final readonly class Button
{
    public function __construct(
        public string $label,
        public string $callbackData,
        public ?string $description = null,
    ) {}
}
