<?php

namespace Tests\Unit;

use App\Enums\WorkspaceType;
use App\Models\Workspace;
use App\Support\FinancialPeriod;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class FinancialPeriodTest extends TestCase
{
    public function test_calculates_standard_calendar_month_period(): void
    {
        $ref = CarbonImmutable::parse('2026-02-15 10:00:00', 'Asia/Jakarta');
        $period = FinancialPeriod::forDate($ref, startDay: 1, timezone: 'Asia/Jakarta');

        $this->assertSame('2026-02-01', $period->start->toDateString());
        $this->assertSame('2026-02-28', $period->end->toDateString());
        $this->assertSame(28, $period->totalDays());
        $this->assertSame(14, $period->daysRemaining($ref));
    }

    public function test_calculates_custom_payday_period_across_month_and_year_boundary(): void
    {
        $beforePayday = CarbonImmutable::parse('2026-01-10 08:00:00', 'Asia/Jakarta');
        $period = FinancialPeriod::forDate($beforePayday, startDay: 25, timezone: 'Asia/Jakarta');

        $this->assertSame('2025-12-25', $period->start->toDateString());
        $this->assertSame('2026-01-24', $period->end->toDateString());
        $this->assertSame(31, $period->totalDays());
        $this->assertSame(15, $period->daysRemaining($beforePayday));

        $onPayday = CarbonImmutable::parse('2026-01-25 00:05:00', 'Asia/Jakarta');
        $nextPeriod = FinancialPeriod::forDate($onPayday, startDay: 25, timezone: 'Asia/Jakarta');

        $this->assertSame('2026-01-25', $nextPeriod->start->toDateString());
        $this->assertSame('2026-02-24', $nextPeriod->end->toDateString());
    }

    public function test_previous_and_next_periods_chain_cleanly(): void
    {
        $ref = CarbonImmutable::parse('2026-03-01 12:00:00', 'Asia/Jakarta');
        $period = FinancialPeriod::forDate($ref, startDay: 25, timezone: 'Asia/Jakarta');

        $this->assertSame('2026-01-25', $period->previous()->start->toDateString());
        $this->assertSame('2026-02-24', $period->previous()->end->toDateString());
        $this->assertSame('2026-03-25', $period->next()->start->toDateString());
        $this->assertSame('2026-04-24', $period->next()->end->toDateString());
    }

    public function test_rejects_invalid_start_day(): void
    {
        $this->expectException(InvalidArgumentException::class);
        FinancialPeriod::forDate(CarbonImmutable::now('Asia/Jakarta'), startDay: 29);
    }

    public function test_for_workspace_uses_workspace_timezone_and_start_day(): void
    {
        $workspace = new Workspace([
            'name' => 'Keluarga',
            'type' => WorkspaceType::Family,
            'timezone' => 'Asia/Makassar',
            'period_start_day' => 15,
        ]);

        $ref = CarbonImmutable::parse('2026-04-10 09:00:00', 'Asia/Makassar');
        $period = FinancialPeriod::forWorkspace($workspace, $ref);

        $this->assertSame('Asia/Makassar', $period->timezone);
        $this->assertSame(15, $period->startDay);
        $this->assertSame('2026-03-15', $period->start->toDateString());
        $this->assertSame('2026-04-14', $period->end->toDateString());
    }
}
