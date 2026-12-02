<?php

namespace Tests\Unit\Capture;

use App\Capture\DTO\ParsedTransaction;
use App\Capture\DTO\ReceiptItem;
use PHPUnit\Framework\TestCase;

class CaptureDtoTest extends TestCase
{
    public function test_parsed_transaction_clamps_confidence_and_roundtrips(): void
    {
        $high = new ParsedTransaction(
            type: 'expense',
            amount: 25_000,
            occurredOn: '2026-12-01',
            accountId: 1,
            categoryId: 2,
            note: 'kopi',
            items: [new ReceiptItem('Kopi Susu', 1, 25_000, 25_000)],
            confidence: 140,
            candidateCategoryIds: [2, 3],
        );

        $low = new ParsedTransaction(
            type: 'income',
            amount: 500_000,
            occurredOn: '2026-12-01',
            confidence: -10,
        );

        $this->assertSame(100, $high->confidence);
        $this->assertSame(0, $low->confidence);

        $restored = ParsedTransaction::fromArray($high->toArray());
        $this->assertSame(25_000, $restored->amount);
        $this->assertCount(1, $restored->items);
        $this->assertSame([2, 3], $restored->candidateCategoryIds);
    }
}
