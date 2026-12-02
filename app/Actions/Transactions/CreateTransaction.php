<?php

namespace App\Actions\Transactions;

use App\Actions\Activity\LogActivity;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CreateTransaction
{
    /**
     * @param  array{
     *     type: TransactionType|string,
     *     account_id: int,
     *     to_account_id?: int|null,
     *     category_id?: int|null,
     *     amount: int,
     *     occurred_on: string,
     *     note?: string|null,
     *     debt_id?: int|null,
     *     recurring_rule_id?: int|null,
     *     idempotency_key?: string|null,
     * }  $data
     *
     * @throws ValidationException
     */
    public function handle(User $actor, Workspace $workspace, array $data): Transaction
    {
        $idempotencyKey = $data['idempotency_key'] ?? null;
        if ($idempotencyKey !== null && $idempotencyKey !== '') {
            $existing = Transaction::query()
                ->where('user_id', $actor->id)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing !== null) {
                return $existing;
            }
        }

        $type = $data['type'] instanceof TransactionType
            ? $data['type']
            : TransactionType::from($data['type']);

        $accountId = $data['account_id'];
        $toAccountId = $type === TransactionType::Transfer ? ($data['to_account_id'] ?? null) : null;
        $categoryId = $type === TransactionType::Transfer ? null : ($data['category_id'] ?? null);

        if ($type === TransactionType::Transfer) {
            if ($toAccountId === null || $toAccountId === $accountId) {
                throw ValidationException::withMessages([
                    'to_account_id' => 'Akun tujuan transfer harus berbeda dari akun asal.',
                ]);
            }
        } elseif ($categoryId === null) {
            throw ValidationException::withMessages([
                'category_id' => 'Kategori wajib dipilih.',
            ]);
        }

        $timezone = $workspace->timezone ?: 'Asia/Jakarta';
        $today = CarbonImmutable::now($timezone)->toDateString();
        $isScheduled = $data['occurred_on'] > $today;

        return DB::transaction(function () use ($actor, $workspace, $data, $type, $accountId, $toAccountId, $categoryId, $isScheduled, $idempotencyKey): Transaction {
            $lockIds = array_values(array_unique(array_filter([$accountId, $toAccountId])));
            sort($lockIds);

            $accounts = Account::query()
                ->inWorkspace($workspace)
                ->whereIn('id', $lockIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            /** @var Account|null $sourceAccount */
            $sourceAccount = $accounts->get($accountId);
            if ($sourceAccount === null || $sourceAccount->isArchived()) {
                throw ValidationException::withMessages([
                    'account_id' => 'Akun tidak ditemukan atau sudah diarsipkan.',
                ]);
            }

            /** @var Account|null $targetAccount */
            $targetAccount = $toAccountId !== null ? $accounts->get($toAccountId) : null;
            if ($type === TransactionType::Transfer && ($targetAccount === null || $targetAccount->isArchived())) {
                throw ValidationException::withMessages([
                    'to_account_id' => 'Akun tujuan tidak ditemukan atau sudah diarsipkan.',
                ]);
            }

            $transaction = Transaction::query()->create([
                'workspace_id' => $workspace->id,
                'user_id' => $actor->id,
                'account_id' => $accountId,
                'to_account_id' => $toAccountId,
                'category_id' => $categoryId,
                'type' => $type,
                'amount' => $data['amount'],
                'occurred_on' => $data['occurred_on'],
                'note' => $data['note'] ?? null,
                'debt_id' => $data['debt_id'] ?? null,
                'recurring_rule_id' => $data['recurring_rule_id'] ?? null,
                'is_scheduled' => $isScheduled,
                'idempotency_key' => $idempotencyKey ?: null,
            ]);

            if (! $isScheduled) {
                $this->applyBalance($type, $data['amount'], $sourceAccount, $targetAccount);
            }

            app(LogActivity::class)->handle($workspace, $actor, 'transaction.created', $transaction, [
                'type_label' => strtolower($type->label()),
                'amount' => Money::format($data['amount']),
                'category' => $transaction->category->name ?? $type->label(),
            ]);

            return $transaction;
        });
    }

    private function applyBalance(
        TransactionType $type,
        int $amount,
        Account $source,
        ?Account $target,
    ): void {
        match ($type) {
            TransactionType::Income => $source->increment('balance', $amount),
            TransactionType::Expense => $source->decrement('balance', $amount),
            TransactionType::Transfer => (function () use ($amount, $source, $target): void {
                $source->decrement('balance', $amount);
                $target?->increment('balance', $amount);
            })(),
        };
    }
}
