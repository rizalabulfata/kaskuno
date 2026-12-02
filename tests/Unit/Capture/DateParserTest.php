<?php

namespace Tests\Unit\Capture;

use App\Capture\Parsers\DateParser;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class DateParserTest extends TestCase
{
    public function test_parses_relative_and_calendar_dates_with_frozen_time(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-01-03 10:00:00', 'Asia/Jakarta'));

        try {
            $parser = new DateParser;

            $this->assertSame('2026-01-03', $parser->parse('kopi hari ini'));
            $this->assertSame('2026-01-03', $parser->parse('kopi tadi'));
            $this->assertSame('2026-01-02', $parser->parse('bakso kemarin'));
            $this->assertSame('2026-01-02', $parser->parse('bakso kmrn'));
            $this->assertSame('2025-12-29', $parser->parse('senin lalu'));
            $this->assertSame('2025-12-20', $parser->parse('20/12'));
            $this->assertSame('2025-12-15', $parser->parse('15 des'));
            $this->assertSame('2025-12-25', $parser->parse('tgl 25'));
            $this->assertSame('2026-01-01', $parser->parse('2026-01-01'));

            // Future dates rejected
            $this->assertNull($parser->parse('lusa'));
            $this->assertNull($parser->parse('besok'));
            $this->assertNull($parser->parse('2026-01-10'));
        } finally {
            CarbonImmutable::setTestNow();
        }
    }
}
