<?php

namespace App\Support;

use InvalidArgumentException;

final class Money
{
    public const int MAX_AMOUNT = 9_999_999_999_999;

    /**
     * Format an integer Rupiah amount for display (e.g. "Rp 1.250.000").
     */
    public static function format(int $amount, bool $withPrefix = true): string
    {
        $isNegative = $amount < 0;
        $absolute = abs($amount);
        $formatted = number_format($absolute, 0, ',', '.');

        $prefix = $withPrefix ? 'Rp ' : '';

        return ($isNegative ? '-' : '').$prefix.$formatted;
    }

    /**
     * Format an integer Rupiah amount with explicit +/- sign for non-zero values.
     */
    public static function signedFormat(int $amount, bool $withPrefix = true): string
    {
        if ($amount > 0) {
            return '+'.self::format($amount, $withPrefix);
        }

        return self::format($amount, $withPrefix);
    }

    /**
     * Parse a formatted Rupiah string into an integer amount.
     *
     * @throws InvalidArgumentException
     */
    public static function parse(string $input): int
    {
        $trimmed = trim($input);
        if ($trimmed === '') {
            throw new InvalidArgumentException('Amount input cannot be empty.');
        }

        $isNegative = str_starts_with($trimmed, '-');
        $digits = preg_replace('/[^\d]/', '', $trimmed) ?? '';

        if ($digits === '') {
            throw new InvalidArgumentException('Amount input does not contain any digits.');
        }

        $value = (int) $digits;

        if ($value > self::MAX_AMOUNT) {
            throw new InvalidArgumentException('Amount exceeds maximum supported limit.');
        }

        return $isNegative ? -$value : $value;
    }
}
