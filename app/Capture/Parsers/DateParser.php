<?php

namespace App\Capture\Parsers;

use Carbon\CarbonImmutable;

final class DateParser
{
    private const MONTHS = [
        'jan' => 1, 'januari' => 1,
        'feb' => 2, 'februari' => 2,
        'mar' => 3, 'maret' => 3,
        'apr' => 4, 'april' => 4,
        'mei' => 5,
        'jun' => 6, 'juni' => 6,
        'jul' => 7, 'juli' => 7,
        'agu' => 8, 'agustus' => 8, 'ags' => 8,
        'sep' => 9, 'september' => 9,
        'okt' => 10, 'oktober' => 10,
        'nov' => 11, 'november' => 11,
        'des' => 12, 'desember' => 12,
    ];

    private const WEEKDAYS = [
        'senin' => CarbonImmutable::MONDAY,
        'selasa' => CarbonImmutable::TUESDAY,
        'rabu' => CarbonImmutable::WEDNESDAY,
        'kamis' => CarbonImmutable::THURSDAY,
        'jumat' => CarbonImmutable::FRIDAY,
        'sabtu' => CarbonImmutable::SATURDAY,
        'minggu' => CarbonImmutable::SUNDAY,
    ];

    /**
     * Parse an Indonesian date expression relative to the workspace timezone.
     * Returns null for explicit future dates (e.g. "lusa", "besok", or future calendar dates).
     */
    public function parse(string $input, string $timezone = 'Asia/Jakarta'): ?string
    {
        $extracted = $this->extract($input, $timezone);

        return $extracted['date'] ?? null;
    }

    /**
     * @return array{date: string, raw: string, matched: bool}|null null when explicitly future date is rejected
     */
    public function extract(string $input, string $timezone = 'Asia/Jakarta'): ?array
    {
        $today = CarbonImmutable::now($timezone)->startOfDay();
        $lower = mb_strtolower(trim($input));

        if ($lower === '') {
            return ['date' => $today->toDateString(), 'raw' => '', 'matched' => false];
        }

        if (preg_match('/\b(besok|lusa)\b/u', $lower) === 1) {
            return null;
        }

        if (preg_match('/\b(kemarin|kmrn)\b/u', $lower, $m) === 1) {
            return ['date' => $today->subDay()->toDateString(), 'raw' => $m[0], 'matched' => true];
        }

        if (preg_match('/\b(hari\s+ini|tadi)\b/u', $lower, $m) === 1) {
            return ['date' => $today->toDateString(), 'raw' => $m[0], 'matched' => true];
        }

        // Weekday names ("senin lalu", "sabtu kemarin", or standalone "senin")
        if (preg_match('/\b(senin|selasa|rabu|kamis|jumat|sabtu|minggu)(?:\s+(?:lalu|kemarin))?\b/u', $lower, $m) === 1) {
            $targetIsoDay = self::WEEKDAYS[$m[1]];
            $candidate = $today->dayOfWeekIso === $targetIsoDay
                ? (str_contains($m[0], 'lalu') || str_contains($m[0], 'kemarin') ? $today->subWeek() : $today)
                : $today->previous($targetIsoDay);

            return ['date' => $candidate->toDateString(), 'raw' => $m[0], 'matched' => true];
        }

        // ISO date YYYY-MM-DD
        if (preg_match('/\b(\d{4})-(\d{2})-(\d{2})\b/', $lower, $m) === 1) {
            $parsed = $this->validDate((int) $m[1], (int) $m[2], (int) $m[3], $timezone);
            if ($parsed === null || $parsed->gt($today)) {
                return null;
            }

            return ['date' => $parsed->toDateString(), 'raw' => $m[0], 'matched' => true];
        }

        // DD/MM/YYYY or DD/MM
        if (preg_match('/\b(\d{1,2})\/(\d{1,2})(?:\/(\d{2,4}))?\b/', $lower, $m) === 1) {
            $day = (int) $m[1];
            $month = (int) $m[2];
            $year = isset($m[3]) ? ((int) $m[3] < 100 ? 2000 + (int) $m[3] : (int) $m[3]) : $today->year;

            $parsed = $this->validDate($year, $month, $day, $timezone);
            if ($parsed === null) {
                return null;
            }
            if (! isset($m[3]) && $parsed->gt($today)) {
                $parsed = $parsed->subYear();
            }
            if ($parsed->gt($today)) {
                return null;
            }

            return ['date' => $parsed->toDateString(), 'raw' => $m[0], 'matched' => true];
        }

        // "12 nov" / "12 november 2026"
        $monthPattern = implode('|', array_keys(self::MONTHS));
        if (preg_match("/\b(\d{1,2})\s+({$monthPattern})(?:\s+(\d{4}))?\b/u", $lower, $m) === 1) {
            $day = (int) $m[1];
            $month = self::MONTHS[$m[2]];
            $year = isset($m[3]) ? (int) $m[3] : $today->year;

            $parsed = $this->validDate($year, $month, $day, $timezone);
            if ($parsed === null) {
                return null;
            }
            if (! isset($m[3]) && $parsed->gt($today)) {
                $parsed = $parsed->subYear();
            }
            if ($parsed->gt($today)) {
                return null;
            }

            return ['date' => $parsed->toDateString(), 'raw' => $m[0], 'matched' => true];
        }

        // "tgl 12" / "tanggal 12"
        if (preg_match('/\b(?:tgl|tanggal)\s+(\d{1,2})\b/u', $lower, $m) === 1) {
            $day = (int) $m[1];
            $parsed = $this->validDate($today->year, $today->month, $day, $timezone);
            if ($parsed === null) {
                return null;
            }
            if ($parsed->gt($today)) {
                $parsed = $this->validDate($today->subMonth()->year, $today->subMonth()->month, $day, $timezone);
                if ($parsed === null || $parsed->gt($today)) {
                    return null;
                }
            }

            return ['date' => $parsed->toDateString(), 'raw' => $m[0], 'matched' => true];
        }

        return ['date' => $today->toDateString(), 'raw' => '', 'matched' => false];
    }

    private function validDate(int $year, int $month, int $day, string $timezone): ?CarbonImmutable
    {
        if (! checkdate($month, $day, $year)) {
            return null;
        }

        return CarbonImmutable::create($year, $month, $day, 0, 0, 0, $timezone)->startOfDay();
    }
}
