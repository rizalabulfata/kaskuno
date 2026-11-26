<?php

namespace App\Actions\Transactions;

use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

final class DeleteTransaction
{
    public function handle(Transaction $transaction): void
    {
        DB::transaction(function () use ($transaction): void {
            /** @var Transaction $locked */
            $locked = Transaction::query()->whereKey($transaction->id)->lockForUpdate()->firstOrFail();

            if (! $locked->is_scheduled) {
                $lockIds = array_values(array_unique(array_filter([
                    $locked->account_id,
                    $locked->to_account_id,
                ])));
                sort($lockIds);

                $accounts = Account::query()
                    ->where('user_id', $locked->user_id)
                    ->whereIn('id', $lockIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                /** @var Account|null $source */
                $source = $accounts->get($locked->account_id);
                /** @var Account|null $target */
                $target = $locked->to_account_id !== null ? $accounts->get($locked->to_account_id) : null;

                if ($source !== null) {
                    match ($locked->type) {
                        TransactionType::Income => $source->decrement('balance', $locked->amount),
                        TransactionType::Expense => $source->increment('balance', $locked->amount),
                        TransactionType::Transfer => (function () use ($locked, $source, $target): void {
                            $source->increment('balance', $locked->amount);
                            $target?->decrement('balance', $locked->amount);
                        })(),
                    };
                }
            }

            $locked->delete();
        });
    }
}
