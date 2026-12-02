<?php

namespace App\Capture\Ocr;

use App\Capture\Contracts\ReceiptExtractor;
use App\Capture\DTO\ReceiptData;
use App\Capture\DTO\ReceiptItem;
use App\Models\Attachment;

final class FakeReceiptExtractor implements ReceiptExtractor
{
    /** @var array<string, ReceiptData> */
    private array $bySha256 = [];

    private ?ReceiptData $defaultData = null;

    public function registerForSha256(string $sha256, ReceiptData $data): self
    {
        $this->bySha256[$sha256] = $data;

        return $this;
    }

    public function setDefault(ReceiptData $data): self
    {
        $this->defaultData = $data;

        return $this;
    }

    public function extract(Attachment $attachment): ReceiptData
    {
        if (isset($this->bySha256[$attachment->sha256])) {
            return $this->bySha256[$attachment->sha256];
        }

        if ($this->defaultData !== null) {
            return $this->defaultData;
        }

        return new ReceiptData(
            merchant: 'Indomaret',
            date: now()->toDateString(),
            time: '12:30',
            currency: 'IDR',
            subtotal: 25_000,
            tax: 0,
            service: 0,
            discount: 0,
            total: 25_000,
            paymentMethod: 'QRIS',
            items: [
                new ReceiptItem('Kopi Susu', 1, 15_000, 15_000),
                new ReceiptItem('Roti Bakar', 1, 10_000, 10_000),
            ],
            rawText: 'INDOMARET TOTAL 25.000',
            language: 'id',
            confidence: 92,
        );
    }
}
