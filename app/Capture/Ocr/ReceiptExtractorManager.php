<?php

namespace App\Capture\Ocr;

use App\Capture\Contracts\ReceiptExtractor;
use InvalidArgumentException;

final class ReceiptExtractorManager
{
    private ?ReceiptExtractor $fakeDriver = null;

    public function driver(?string $name = null): ReceiptExtractor
    {
        if ($this->fakeDriver !== null) {
            return $this->fakeDriver;
        }

        $driver = $name ?? (string) config('capture.ocr.driver', 'fake');

        return match ($driver) {
            'fake' => app(FakeReceiptExtractor::class),
            'vision_llm' => app(VisionLlmReceiptExtractor::class),
            default => throw new InvalidArgumentException("Unsupported OCR driver [{$driver}]."),
        };
    }

    public function fake(ReceiptExtractor $extractor): void
    {
        $this->fakeDriver = $extractor;
    }

    public function clearFake(): void
    {
        $this->fakeDriver = null;
    }
}
