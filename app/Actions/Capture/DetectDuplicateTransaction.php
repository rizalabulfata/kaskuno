<?php

namespace App\Actions\Capture;

use App\Capture\DTO\ParsedTransaction;
use App\Capture\Parsers\CategoryGuesser;
use App\Models\Transaction;
use App\Models\Workspace;

final class DetectDuplicateTransaction
{
    public function __construct(
        private readonly CategoryGuesser $categoryGuesser,
    ) {}

    public function findSimilar(Workspace $workspace, ParsedTransaction $parsed): ?Transaction
    {
        if ($parsed->amount === null || $parsed->amount <= 0) {
            return null;
        }

        $candidates = Transaction::query()
            ->inWorkspace($workspace)
            ->where('amount', $parsed->amount)
            ->whereDate('occurred_on', $parsed->occurredOn)
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        if ($candidates->isEmpty()) {
            return null;
        }

        $noteTokens = $this->categoryGuesser->tokenize((string) ($parsed->note ?? $parsed->merchant ?? ''));
        $cutoff = now()->subMinutes(10);

        foreach ($candidates as $tx) {
            if ($tx->created_at !== null && $tx->created_at->gte($cutoff)) {
                return $tx;
            }

            if ($noteTokens !== [] && $tx->note !== null) {
                $txTokens = $this->categoryGuesser->tokenize($tx->note);
                if (array_intersect($noteTokens, $txTokens) !== []) {
                    return $tx;
                }
            }
        }

        return null;
    }
}
