<?php

namespace App\Capture\Parsers;

use App\Support\Money;

/**
 * Deterministic Indonesian Rupiah amount parser (integer arithmetic only).
 *
 * Supported rules:
 * - Compound: "2jt500rb" = 2_500_000, "2jt500" (3 digits after jt) = 2_500_000, "1jt25rb" = 1_025_000
 * - Unit suffixes: rb / ribu (x1_000), k (x1_000), jt / juta (x1_000_000), perak (x1)
 * - Decimal comma/dot ONLY with unit suffix: "1,5jt" = 1_500_000, "2.5rb" = 2_500
 * - Thousands separator: "." followed by exactly 3 digits ("25.000", "1.250.000", "Rp25.000", "25.000,-")
 * - Plain integer: "25000", "500"
 * - Rejects <= 0, overflow (> Money::MAX_AMOUNT), or ambiguous patterns.
 */
final class AmountParser
{
    public function parse(string $input): ?int
    {
        $extracted = $this->extract($input);

        return $extracted['amount'] ?? null;
    }

    /**
     * Extract the first valid Indonesian Rupiah amount and its matched raw token.
     *
     * @return array{amount: int, raw: string}|null
     */
    public function extract(string $input): ?array
    {
        $trimmed = trim($input);
        if ($trimmed === '') {
            return null;
        }

        // 1. Compound "XjtYrb" or "XjtY" (e.g. 2jt500rb, 2jt500, 1juta250ribu)
        if (preg_match('/(?<![\d\w])([+]?\s*\d{1,6})\s*(?:jt|juta)\s*(\d{1,3})\s*(rb|ribu|k)?\b/iu', $trimmed, $m) === 1) {
            $millions = (int) preg_replace('/\D/', '', $m[1]);
            $subDigits = $m[2];
            $subUnit = mb_strtolower($m[3] ?? '');

            if ($millions > 0) {
                $subValue = match (true) {
                    $subUnit !== '' => ((int) $subDigits) * 1000,
                    strlen($subDigits) === 3 => ((int) $subDigits) * 1000,
                    default => null,
                };

                if ($subValue !== null) {
                    $total = ($millions * 1_000_000) + $subValue;
                    if ($total > 0 && $total <= Money::MAX_AMOUNT) {
                        return ['amount' => $total, 'raw' => trim($m[0])];
                    }
                }
            }
        }

        // 2. Unit-suffixed amounts (rb, ribu, k, jt, juta, perak) with optional comma/dot decimal
        if (preg_match('/(?<![\d.,])(?:rp\.?\s*)?(\d{1,3}(?:\.\d{3})+|\d+(?:[.,]\d{1,3})?)\s*(jt|juta|rb|ribu|k|perak)\b/iu', $trimmed, $m) === 1) {
            $numStr = $m[1];
            $unit = mb_strtolower($m[2]);

            $multiplier = match ($unit) {
                'jt', 'juta' => 1_000_000,
                'rb', 'ribu', 'k' => 1_000,
                default => 1,
            };

            $amount = $this->scaleNumberString($numStr, $multiplier);
            if ($amount !== null && $amount > 0 && $amount <= Money::MAX_AMOUNT) {
                return ['amount' => $amount, 'raw' => trim($m[0])];
            }

            return null;
        }

        // 3. Formatted or plain Rupiah numbers: "Rp 25.000", "25.000,-", "1.250.000", "25000"
        $candidates = [];
        if (preg_match_all('/(?:rp\.?\s*)?(\d{1,3}(?:\.\d{3})+|\d+)(?:,-)?/iu', $trimmed, $matches, PREG_SET_ORDER) > 0) {
            foreach ($matches as $m) {
                $raw = trim($m[0]);
                $digitsOnly = str_replace('.', '', $m[1]);
                if ($digitsOnly === '' || ! ctype_digit($digitsOnly)) {
                    continue;
                }

                // Skip small standalone date/time-like numbers if preceded by tgl or / or :
                $pos = strpos($trimmed, $raw);
                if ($pos !== false && $pos > 0) {
                    $before = substr($trimmed, max(0, $pos - 4), min(4, $pos));
                    if (preg_match('/(?:tgl\s*|\/|:|-)$/i', $before) === 1) {
                        continue;
                    }
                }

                $val = (int) $digitsOnly;
                if ($val <= 0 || $val > Money::MAX_AMOUNT) {
                    return null;
                }

                $candidates[] = ['amount' => $val, 'raw' => $raw];
            }
        }

        if ($candidates === []) {
            return null;
        }

        // Prefer explicit Rp prefix or thousands-separated or larger numeric token
        usort($candidates, function (array $a, array $b): int {
            $aHasRp = stripos($a['raw'], 'rp') !== false || str_contains($a['raw'], '.');
            $bHasRp = stripos($b['raw'], 'rp') !== false || str_contains($b['raw'], '.');
            if ($aHasRp !== $bHasRp) {
                return $bHasRp <=> $aHasRp;
            }

            return $b['amount'] <=> $a['amount'];
        });

        return $candidates[0];
    }

    private function scaleNumberString(string $numStr, int $multiplier): ?int
    {
        // Grouped thousands like "1.500" with rb/jt
        if (preg_match('/^\d{1,3}(?:\.\d{3})+$/', $numStr) === 1) {
            $base = (int) str_replace('.', '', $numStr);

            return $this->safeMultiply($base, $multiplier);
        }

        // Decimal with comma or dot (e.g. "1,5" or "1.5")
        if (preg_match('/^(\d+)[.,](\d{1,3})$/', $numStr, $m) === 1) {
            $whole = (int) $m[1];
            $fracStr = $m[2];
            $scale = 10 ** strlen($fracStr);
            if ($multiplier % $scale !== 0) {
                return null;
            }

            $wholePart = $this->safeMultiply($whole, $multiplier);
            $fracPart = $this->safeMultiply((int) $fracStr, intdiv($multiplier, $scale));
            if ($wholePart === null || $fracPart === null) {
                return null;
            }

            $sum = $wholePart + $fracPart;

            return $sum <= Money::MAX_AMOUNT ? $sum : null;
        }

        if (ctype_digit($numStr)) {
            return $this->safeMultiply((int) $numStr, $multiplier);
        }

        return null;
    }

    private function safeMultiply(int $a, int $b): ?int
    {
        if ($a === 0 || $b === 0) {
            return 0;
        }

        if ($a > intdiv(Money::MAX_AMOUNT, $b)) {
            return null;
        }

        return $a * $b;
    }
}
