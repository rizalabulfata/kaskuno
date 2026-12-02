<?php

namespace App\Capture\Parsers;

final class IntentClassifier
{
    public const INTENT_EXPENSE = 'expense';

    public const INTENT_INCOME = 'income';

    public const INTENT_TRANSFER = 'transfer';

    public const INTENT_DEBT = 'debt';

    public const INTENT_SAVING = 'saving';

    public function classify(string $input): string
    {
        $trimmed = trim($input);
        $lower = mb_strtolower($trimmed);

        if ($lower === '') {
            return self::INTENT_EXPENSE;
        }

        // Recognized P1 intents (checked early for debt/saving keywords)
        if (preg_match('/\b(hutang|piutang|utang|pinjam|bayar\s+hutang)\b/u', $lower) === 1) {
            return self::INTENT_DEBT;
        }

        if (preg_match('/\b(nabung|menabung|setor\s+tabungan|target\s+tabungan)\b/u', $lower) === 1) {
            return self::INTENT_SAVING;
        }

        // Transfer: "transfer bca ke gopay 100rb", "pindah dana ke bca", "tf gopay ke ovo"
        if (preg_match('/\b(transfer|pindah|tf)\b.*\bke\b/u', $lower) === 1) {
            return self::INTENT_TRANSFER;
        }

        // Income: leading "+" or income keywords
        if (str_starts_with($trimmed, '+')) {
            return self::INTENT_INCOME;
        }

        if (preg_match('/\b(gaji|gajian|terima|masuk|dapat|bonus|untung|refund|dividen|thr|komisi|cashback|fee|omzet|angpao|kupon|bunga\s+deposito)\b/u', $lower) === 1) {
            return self::INTENT_INCOME;
        }

        return self::INTENT_EXPENSE;
    }
}
