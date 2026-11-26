<?php

namespace Tests\Unit;

use App\Support\Money;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_formats_rupiah_amounts(): void
    {
        $this->assertSame('Rp 0', Money::format(0));
        $this->assertSame('Rp 1.250.000', Money::format(1_250_000));
        $this->assertSame('-Rp 50.000', Money::format(-50_000));
        $this->assertSame('1.250.000', Money::format(1_250_000, withPrefix: false));
    }

    public function test_signed_format_adds_plus_for_positive_amounts(): void
    {
        $this->assertSame('+Rp 25.000', Money::signedFormat(25_000));
        $this->assertSame('Rp 0', Money::signedFormat(0));
        $this->assertSame('-Rp 25.000', Money::signedFormat(-25_000));
    }

    public function test_parses_formatted_rupiah_strings(): void
    {
        $this->assertSame(1_250_000, Money::parse('Rp 1.250.000'));
        $this->assertSame(50_000, Money::parse('50.000'));
        $this->assertSame(-75_000, Money::parse('-Rp 75.000'));
        $this->assertSame(Money::MAX_AMOUNT, Money::parse('9.999.999.999.999'));
    }

    public function test_rejects_empty_or_overflow_inputs(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Money::parse('   ');
    }

    public function test_rejects_amount_above_max(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Money::parse('10.000.000.000.000');
    }
}
