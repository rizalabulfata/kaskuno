<?php

namespace App\Actions\Transactions;

use App\Actions\Activity\LogActivity;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Transaction;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class UpdateTransaction
{
    /**
     * @param  array{
     *     type?: TransactionType|string,
     *     account_id?: int,
     *     to_account_id?: int|null,
     *     category_id?: int|null,
     *     amount?: int,
     *     occurred_on?: string,
     *     note?: string|null,
     * }  $data
     *
     * @throws ValidationException
     */
    public function handle(Transaction $transaction, array $data): Transaction
    {
        $newType = isset($data['type'])
            ? ($data['type'] instanceof TransactionType ? $data['type'] : TransactionType::from($data['type']))
            : $transaction->type;

        if ($transaction->debt_id !== null && $newType !== $transaction->type) {
            throw ValidationException::withMessages([
                'type' => 'Transaksi yang terhubung ke hutang/piutang tidak dapat diubah tipenya.',
            ]);
        }

        $newAccountId = $data['account_id'] ?? $transaction->account_id;
        $newToAccountId = $newType === TransactionType::Transfer
            ? ($data['to_account_id'] ?? $transaction->to_account_id)
            : null;
        $newCategoryId = $newType === TransactionType::Transfer
            ? null
            : ($data['category_id'] ?? $transaction->category_id);

        if ($newType === TransactionType::Transfer) {
            if ($newToAccountId === null || $newToAccountId === $newAccountId) {
                throw ValidationException::withMessages([
                    'to_account_id' => 'Akun tujuan transfer harus berbeda dari akun asal.',
                ]);
            }
        } elseif ($newCategoryId === null) {
            throw ValidationException::withMessages([
                'category_id' => 'Kategori wajib dipilih.',
            ]);
        }

        $newAmount = $data['amount'] ?? $transaction->amount;
        $newOccurredOn = $data['occurred_on'] ?? $transaction->occurred_on->toDateString();
        $timezone = $transaction->workspace->timezone ?: 'Asia/Jakarta';
        $today = CarbonImmutable::now($timezone)->toDateString();
        $newIsScheduled = $newOccurredOn > $today;

        return DB::transaction(function () use (
            $transaction,
            $data,
            $newType,
            $newAccountId,
            $newToAccountId,
            $newCategoryId,
            $newAmount,
            $newOccurredOn,
            $newIsScheduled,
        ): Transaction {
            /** @var Transaction $locked */
            $locked = Transaction::query()->whereKey($transaction->id)->lockForUpdate()->firstOrFail();

            $lockIds = array_values(array_unique(array_filter([
                $locked->account_id,
                $locked->to_account_id,
                $newAccountId,
                $newToAccountId,
            ])));
            sort($lockIds);

            $accounts = Account::query()
                ->inWorkspace($locked->workspace_id)
                ->whereIn('id', $lockIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if (! $locked->is_scheduled) {
                $this->reverseBalance(
                    $locked->type,
                    $locked->amount,
                    $accounts->get($locked->account_id),
                    $locked->to_account_id !== null ? $accounts->get($locked->to_account_id) : null,
                );
            }

            /** @var Account|null $newSource */
            $newSource = $accounts->get($newAccountId);
            if ($newSource === null || $newSource->isArchived()) {
                throw ValidationException::withMessages([
                    'account_id' => 'Akun tidak ditemukan atau sudah diarsipkan.',
                ]);
            }

            /** @var Account|null $newTarget */
            $newTarget = $newToAccountId !== null ? $accounts->get($newToAccountId) : null;
            if ($newType === TransactionType::Transfer && ($newTarget === null || $newTarget->isArchived())) {
                throw ValidationException::withMessages([
                    'to_account_id' => 'Akun tujuan tidak ditemukan atau sudah diarsipkan.',
                ]);
            }

            $locked->update([
                'type' => $newType,
                'account_id' => $newAccountId,
                'to_account_id' => $newToAccountId,
                'category_id' => $newCategoryId,
                'amount' => $newAmount,
                'occurred_on' => $newOccurredOn,
                'note' => array_key_exists('note', $data) ? $data['note'] : $locked->note,
                'is_scheduled' => $newIsScheduled,
            ]);

            if (! $newIsScheduled) {
                $this->applyBalance($newType, $newAmount, $newSource, $newTarget);
            }

            app(LogActivity::class)->handle($locked->workspace_id, auth()->user(), 'transaction.updated', $locked, [
                'type_label' => strtolower($newType->label()),
                'amount' => Money::format($newAmount),
            ]);

            return $locked;
        });
    }

    private function applyBalance(TransactionType $type, int $amount, Account $source, ?Account $target): void
    {
        match ($type) {
            TransactionType::Income => $source->increment('balance', $amount),
            TransactionType::Expense => $source->decrement('balance', $amount),
            TransactionType::Transfer => (function () use ($amount, $source, $target): void {
                $source->decrement('balance', $amount);
                $target?->increment('balance', $amount);
            })(),
        };
    }

    private function reverseBalance(TransactionType $type, int $amount, ?Account $source, ?Account $target): void
    {
        if ($source === null) {
            return;
        }

        match ($type) {
            TransactionType::Income => $source->decrement('balance', $amount),
            TransactionType::Expense => $source->increment('balance', $amount),
            TransactionType::Transfer => (function () use ($amount, $source, $target): void {
                $source->increment('balance', $amount);
                $target?->decrement('balance', $amount);
            })(),
        };
    }
}
