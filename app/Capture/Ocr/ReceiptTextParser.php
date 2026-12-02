<?php

namespace App\Capture\Ocr;

use App\Capture\DTO\ReceiptData;
use App\Capture\DTO\ReceiptItem;
use Carbon\CarbonImmutable;

final class ReceiptTextParser
{
    private const MONTHS = [
        'jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4,
        'mei' => 5, 'may' => 5, 'jun' => 6, 'jul' => 7,
        'agu' => 8, 'aug' => 8, 'sep' => 9, 'okt' => 10,
        'oct' => 10, 'nov' => 11, 'des' => 12, 'dec' => 12,
    ];

    public function parse(string $rawText): ReceiptData
    {
        $lines = preg_split('/\r\n|\r|\n/', trim($rawText)) ?: [];
        $lines = array_values(array_filter(array_map('trim', $lines), fn (string $l): bool => $l !== ''));

        $merchant = $this->extractMerchant($lines);
        $date = $this->extractDate($rawText);
        $paymentMethod = $this->extractPaymentMethod($rawText);

        $subtotal = null;
        $tax = null;
        $service = null;
        $discount = null;
        $total = null;
        $items = [];

        foreach ($lines as $line) {
            $upper = mb_strtoupper($line);

            if (preg_match('/\b(GRAND\s+TOTAL|TOTAL\s+BAYAR|TOTAL\s+BELANJA|HARGA\s+JUAL|JUMLAH\s+BAYAR|TAGIHAN|TOTAL|JUMLAH|NOMINAL)\b/u', $upper) === 1
                && ! str_contains($upper, 'SUBTOTAL')
                && ! str_contains($upper, 'SUB TOTAL')
                && ! str_contains($upper, 'ITEM')
            ) {
                $amt = $this->extractLineAmount($line);
                if ($amt !== null && $amt > 0) {
                    $total = $amt;
                }

                continue;
            }

            if (preg_match('/\b(SUB\s*TOTAL)\b/u', $upper) === 1) {
                $amt = $this->extractLineAmount($line);
                if ($amt !== null) {
                    $subtotal = $amt;
                }

                continue;
            }

            if (preg_match('/\b(PPN|PAJAK|TAX|PB1)\b/u', $upper) === 1) {
                $amt = $this->extractLineAmount($line);
                if ($amt !== null) {
                    $tax = $amt;
                }

                continue;
            }

            if (preg_match('/\b(SERVICE|BIAYA\s+LAYANAN|ADMIN)\b/u', $upper) === 1) {
                $amt = $this->extractLineAmount($line);
                if ($amt !== null) {
                    $service = $amt;
                }

                continue;
            }

            if (preg_match('/\b(DISKON|DISC|POTONGAN)\b/u', $upper) === 1) {
                $amt = $this->extractLineAmount($line);
                if ($amt !== null) {
                    $discount = $amt;
                }

                continue;
            }

            // Item line: e.g. "Kopi Susu 2 x 15.000 30.000" or "2x 15.000"
            if (preg_match('/^(.+?)\s+(\d+(?:[.,]\d+)?)\s*[xX*×]\s*(?:rp\.?\s*)?(\d{1,3}(?:[.,]\d{3})+|\d+)\s+(?:rp\.?\s*)?(\d{1,3}(?:[.,]\d{3})+|\d+)$/u', $line, $m) === 1) {
                $items[] = new ReceiptItem(
                    name: trim($m[1]),
                    qty: (float) str_replace(',', '.', $m[2]),
                    unitPrice: $this->toInt($m[3]),
                    total: $this->toInt($m[4]),
                );
            }
        }

        if ($total === null && $subtotal !== null) {
            $total = max(0, $subtotal + ($tax ?? 0) + ($service ?? 0) - ($discount ?? 0));
        }

        $confidence = 30;
        if ($total !== null && $total > 0) {
            $confidence += 45;
        }
        if ($merchant !== null) {
            $confidence += 15;
        }
        if ($date !== null) {
            $confidence += 10;
        }

        return new ReceiptData(
            merchant: $merchant,
            date: $date,
            time: null,
            currency: 'IDR',
            subtotal: $subtotal,
            tax: $tax,
            service: $service,
            discount: $discount,
            total: $total,
            paymentMethod: $paymentMethod,
            items: $items,
            rawText: $rawText,
            language: 'id',
            confidence: min(100, $confidence),
        );
    }

    /**
     * @param  list<string>  $lines
     */
    private function extractMerchant(array $lines): ?string
    {
        foreach (array_slice($lines, 0, 4) as $line) {
            if (preg_match('/[A-Za-z]{3,}/', $line) === 1 && preg_match('/^\d/', $line) !== 1) {
                return mb_substr($line, 0, 80);
            }
        }

        return null;
    }

    private function extractDate(string $text): ?string
    {
        if (preg_match('/\b(\d{4})-(\d{2})-(\d{2})\b/', $text, $m) === 1) {
            return checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? "{$m[1]}-{$m[2]}-{$m[3]}" : null;
        }

        if (preg_match('/\b(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{2,4})\b/', $text, $m) === 1) {
            $day = (int) $m[1];
            $month = (int) $m[2];
            $year = (int) $m[3];
            if ($year < 100) {
                $year += 2000;
            }
            if (checkdate($month, $day, $year)) {
                return CarbonImmutable::create($year, $month, $day)->toDateString();
            }
        }

        $months = implode('|', array_keys(self::MONTHS));
        if (preg_match("/\b(\d{1,2})[\s\-]+({$months})[\s\-]+(\d{2,4})\b/iu", $text, $m) === 1) {
            $day = (int) $m[1];
            $month = self::MONTHS[mb_strtolower($m[2])];
            $year = (int) $m[3];
            if ($year < 100) {
                $year += 2000;
            }
            if (checkdate($month, $day, $year)) {
                return CarbonImmutable::create($year, $month, $day)->toDateString();
            }
        }

        return null;
    }

    private function extractPaymentMethod(string $text): ?string
    {
        $upper = mb_strtoupper($text);
        foreach (['QRIS', 'GOPAY', 'OVO', 'DANA', 'SHOPEEPAY', 'DEBIT BCA', 'BCA', 'BRI', 'BNI', 'MANDIRI', 'TUNAI', 'CASH'] as $method) {
            if (str_contains($upper, $method)) {
                return $method === 'CASH' ? 'Tunai' : $method;
            }
        }

        return null;
    }

    private function extractLineAmount(string $line): ?int
    {
        if (preg_match_all('/(?:rp\.?\s*)?(\d{1,3}(?:[.,]\d{3})+|\d+)/iu', $line, $matches) > 0) {
            $last = end($matches[1]);
            if (is_string($last)) {
                return $this->toInt($last);
            }
        }

        return null;
    }

    private function toInt(string $num): int
    {
        return (int) str_replace(['.', ','], '', $num);
    }
}
