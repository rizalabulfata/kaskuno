<?php

namespace App\Capture\DTO;

final readonly class DownloadedMedia
{
    public function __construct(
        public string $bytes,
        public string $mime,
        public ?string $filename = null,
    ) {}
}
