<?php

namespace App\Capture\DTO;

final readonly class ReceiptData
{
    /**
     * @param  list<ReceiptItem>  $items
     */
    public function __construct(
        public ?string $merchant,
        public ?string $date,
        public ?string $time,
        public string $currency,
        public ?int $subtotal,
        public ?int $tax,
        public ?int $service,
        public ?int $discount,
        public ?int $total,
        public ?string $paymentMethod,
        public array $items = [],
        public string $rawText = '',
        public string $language = 'id',
        public int $confidence = 0,
    ) {}
}
