<?php

namespace App\Capture\DTO;

final readonly class ReceiptItem
{
    public function __construct(
        public string $name,
        public float $qty,
        public int $unitPrice,
        public int $total,
    ) {}

    /**
     * @return array{name: string, qty: float, unit_price: int, total: int}
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'qty' => $this->qty,
            'unit_price' => $this->unitPrice,
            'total' => $this->total,
        ];
    }

    /**
     * @param  array{name?: string, qty?: int|float, unit_price?: int, total?: int}  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            name: (string) ($data['name'] ?? ''),
            qty: (float) ($data['qty'] ?? 1),
            unitPrice: (int) ($data['unit_price'] ?? 0),
            total: (int) ($data['total'] ?? 0),
        );
    }
}
