<?php

namespace App\Capture\Parsers;

use App\Capture\DTO\ParsedTransaction;
use App\Models\ChannelIdentity;
use App\Models\Workspace;

final class TextTransactionParser
{
    public function __construct(
        private readonly AmountParser $amounts,
        private readonly DateParser $dates,
        private readonly IntentClassifier $intents,
        private readonly CategoryGuesser $categories,
        private readonly AccountGuesser $accounts,
    ) {}

    /**
     * Parse up to 10 lines of Indonesian transaction text into ParsedTransaction DTOs.
     *
     * @return array{
     *     transactions: list<ParsedTransaction>,
     *     unsupported_intent: string|null,
     *     future_date_rejected: bool
     * }
     */
    public function parse(
        string $text,
        Workspace $workspace,
        ?ChannelIdentity $identity = null,
    ): array {
        $lines = preg_split('/\r\n|\r|\n/', trim($text)) ?: [];
        $lines = array_values(array_filter(array_map('trim', $lines), fn (string $l): bool => $l !== ''));
        $lines = array_slice($lines, 0, 10);

        $results = [];
        $unsupportedIntent = null;
        $futureDateRejected = false;
        $timezone = $workspace->timezone ?: 'Asia/Jakarta';

        foreach ($lines as $line) {
            $intent = $this->intents->classify($line);
            if ($intent === IntentClassifier::INTENT_DEBT || $intent === IntentClassifier::INTENT_SAVING) {
                $unsupportedIntent = $intent;

                continue;
            }

            $amountResult = $this->amounts->extract($line);
            if ($amountResult === null) {
                continue;
            }

            $dateResult = $this->dates->extract($line, $timezone);
            if ($dateResult === null) {
                $futureDateRejected = true;

                continue;
            }

            $accountResult = $this->accounts->guess($workspace, $intent, $line, $identity);

            $note = $this->buildNote(
                $line,
                $amountResult['raw'],
                $dateResult['raw'],
                $accountResult['matched_tokens'],
            );

            $categoryResult = $this->categories->guess(
                $workspace,
                $intent,
                $note !== '' ? $note : $line,
            );

            // Weighted confidence: amount 40 + category 30 + account 15 + date 15
            $confidence = 40;
            $confidence += (int) round(($categoryResult['confidence'] / 100) * 30);
            $confidence += (int) round(($accountResult['confidence'] / 100) * 15);
            $confidence += $dateResult['matched'] ? 15 : 12;

            $results[] = new ParsedTransaction(
                type: $intent,
                amount: $amountResult['amount'],
                occurredOn: $dateResult['date'],
                accountId: $accountResult['account_id'],
                toAccountId: $accountResult['to_account_id'],
                categoryId: $categoryResult['category_id'],
                note: $note !== '' ? mb_substr($note, 0, 255) : null,
                merchant: null,
                items: [],
                confidence: $confidence,
                candidateCategoryIds: $categoryResult['candidates'],
            );
        }

        return [
            'transactions' => $results,
            'unsupported_intent' => $unsupportedIntent,
            'future_date_rejected' => $futureDateRejected,
        ];
    }

    /**
     * @param  list<string>  $accountTokens
     */
    private function buildNote(
        string $line,
        string $amountRaw,
        string $dateRaw,
        array $accountTokens,
    ): string {
        $note = $line;

        if ($amountRaw !== '') {
            $note = preg_replace('/'.preg_quote($amountRaw, '/').'/iu', ' ', $note, 1) ?? $note;
        }

        if ($dateRaw !== '') {
            $note = preg_replace('/\b'.preg_quote($dateRaw, '/').'\b/iu', ' ', $note, 1) ?? $note;
        }

        foreach ($accountTokens as $token) {
            $note = preg_replace('/\b(?:pakai|via|dari|ke)?\s*'.preg_quote($token, '/').'\b/iu', ' ', $note) ?? $note;
        }

        $note = ltrim($note, "+- \t");
        $note = preg_replace('/\s+/u', ' ', trim($note)) ?? '';

        return $note;
    }
}
