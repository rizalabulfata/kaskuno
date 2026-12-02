<?php

namespace App\Support;

use App\Models\User;
use App\Models\Workspace;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

final readonly class FinancialPeriod
{
    public function __construct(
        public CarbonImmutable $start,
        public CarbonImmutable $end,
        public int $startDay,
        public string $timezone,
    ) {}

    public static function forWorkspace(Workspace $workspace, ?CarbonImmutable $referenceDate = null): self
    {
        $timezone = $workspace->timezone ?: 'Asia/Jakarta';
        $startDay = $workspace->period_start_day ?: 1;

        return self::forDate(
            referenceDate: $referenceDate ?? CarbonImmutable::now($timezone),
            startDay: $startDay,
            timezone: $timezone,
        );
    }

    /**
     * @deprecated Use forWorkspace() instead.
     */
    public static function forUser(?User $user, ?CarbonImmutable $referenceDate = null): self
    {
        if ($user?->currentWorkspace !== null) {
            return self::forWorkspace($user->currentWorkspace, $referenceDate);
        }

        $timezone = $user->timezone ?? 'Asia/Jakarta';
        $startDay = $user->period_start_day ?? 1;

        return self::forDate(
            referenceDate: $referenceDate ?? CarbonImmutable::now($timezone),
            startDay: $startDay,
            timezone: $timezone,
        );
    }

    public static function forDate(
        CarbonImmutable $referenceDate,
        int $startDay = 1,
        string $timezone = 'Asia/Jakarta',
    ): self {
        if ($startDay < 1 || $startDay > 28) {
            throw new InvalidArgumentException('period_start_day must be between 1 and 28.');
        }

        $local = $referenceDate->setTimezone($timezone)->startOfDay();

        if ($local->day >= $startDay) {
            $start = $local->day($startDay);
            $end = $start->addMonthNoOverflow()->subDay();
        } else {
            $start = $local->subMonthNoOverflow()->day($startDay);
            $end = $local->day($startDay)->subDay();
        }

        return new self(
            start: $start,
            end: $end->endOfDay(),
            startDay: $startDay,
            timezone: $timezone,
        );
    }

    public function previous(): self
    {
        return self::forDate(
            referenceDate: $this->start->subDay(),
            startDay: $this->startDay,
            timezone: $this->timezone,
        );
    }

    public function next(): self
    {
        return self::forDate(
            referenceDate: $this->end->addDay(),
            startDay: $this->startDay,
            timezone: $this->timezone,
        );
    }

    public function totalDays(): int
    {
        return (int) $this->start->startOfDay()->diffInDays($this->end->startOfDay()) + 1;
    }

    public function daysRemaining(?CarbonImmutable $now = null): int
    {
        $today = ($now ?? CarbonImmutable::now($this->timezone))
            ->setTimezone($this->timezone)
            ->startOfDay();

        $endDay = $this->end->startOfDay();

        if ($today->gt($endDay)) {
            return 0;
        }

        if ($today->lt($this->start->startOfDay())) {
            return $this->totalDays();
        }

        return (int) $today->diffInDays($endDay) + 1;
    }

    public function contains(CarbonImmutable $date): bool
    {
        $local = $date->setTimezone($this->timezone);

        return $local->betweenIncluded($this->start, $this->end);
    }
}
