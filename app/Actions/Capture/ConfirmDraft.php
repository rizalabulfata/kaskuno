<?php

namespace App\Actions\Capture;

use App\Actions\Activity\LogActivity;
use App\Actions\Transactions\CreateTransaction;
use App\Capture\Parsers\CategoryGuesser;
use App\Enums\DraftStatus;
use App\Enums\TransactionType;
use App\Enums\WorkspacePermission;
use App\Models\Account;
use App\Models\CaptureDraft;
use App\Models\CaptureLearning;
use App\Models\Category;
use App\Models\Transaction;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ConfirmDraft
{
    public function __construct(
        private readonly CreateTransaction $createTransaction,
        private readonly CategoryGuesser $categoryGuesser,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(CaptureDraft $draft): Transaction
    {
        if ($draft->status === DraftStatus::Confirmed && $draft->transaction !== null) {
            return $draft->transaction;
        }

        if ($draft->status !== DraftStatus::Pending) {
            throw ValidationException::withMessages([
                'draft' => __('capture.not_found_draft', [], 'id'),
            ]);
        }

        if ($draft->isExpired()) {
            $draft->forceFill(['status' => DraftStatus::Expired, 'state' => null])->save();
            throw ValidationException::withMessages([
                'draft' => __('capture.expired_draft', [], 'id'),
            ]);
        }

        $user = $draft->user;
        $workspace = $draft->workspace;

        if (! $user->hasWorkspacePermission($workspace, WorkspacePermission::CreateTransaction)) {
            throw ValidationException::withMessages([
                'workspace' => __('capture.viewer_blocked', [], 'id'),
            ]);
        }

        $parsed = $draft->parsed;
        $type = TransactionType::from((string) ($parsed['type'] ?? 'expense'));
        $amount = (int) ($parsed['amount'] ?? 0);
        $occurredOn = (string) ($parsed['occurred_on'] ?? now($workspace->timezone ?: 'Asia/Jakarta')->toDateString());
        $accountId = isset($parsed['account_id']) ? (int) $parsed['account_id'] : null;
        $toAccountId = isset($parsed['to_account_id']) ? (int) $parsed['to_account_id'] : null;
        $categoryId = isset($parsed['category_id']) ? (int) $parsed['category_id'] : null;
        $note = isset($parsed['note']) ? (string) $parsed['note'] : null;

        if ($amount <= 0 || $amount > Money::MAX_AMOUNT) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal transaksi harus lebih dari 0.',
            ]);
        }

        if ($accountId === null) {
            throw ValidationException::withMessages([
                'account_id' => 'Akun wajib dipilih.',
            ]);
        }

        $account = Account::query()->inWorkspace($workspace)->active()->find($accountId);
        if ($account === null) {
            throw ValidationException::withMessages([
                'account_id' => 'Akun tidak ditemukan di workspace ini.',
            ]);
        }

        if ($type === TransactionType::Transfer) {
            $toAccount = $toAccountId !== null
                ? Account::query()->inWorkspace($workspace)->active()->find($toAccountId)
                : null;
            if ($toAccount === null || $toAccount->id === $account->id) {
                throw ValidationException::withMessages([
                    'to_account_id' => 'Akun tujuan tidak valid.',
                ]);
            }
            $categoryId = null;
        } else {
            $category = $categoryId !== null
                ? Category::query()->inWorkspace($workspace)->active()->find($categoryId)
                : null;
            if ($category === null) {
                throw ValidationException::withMessages([
                    'category_id' => 'Kategori wajib dipilih di workspace ini.',
                ]);
            }
        }

        return DB::transaction(function () use ($draft, $user, $workspace, $type, $amount, $occurredOn, $accountId, $toAccountId, $categoryId, $note): Transaction {
            $transaction = $this->createTransaction->handle($user, $workspace, [
                'type' => $type,
                'account_id' => $accountId,
                'to_account_id' => $toAccountId,
                'category_id' => $categoryId,
                'amount' => $amount,
                'occurred_on' => $occurredOn,
                'note' => $note,
                'idempotency_key' => "draft-{$draft->id}",
            ]);

            if ($categoryId !== null && $note !== null && $note !== '') {
                $this->recordLearning($workspace->id, $note, $categoryId, $accountId);
            }

            if ($draft->attachment !== null) {
                $draft->attachment->forceFill([
                    'attachable_type' => Transaction::class,
                    'attachable_id' => $transaction->id,
                ])->save();
            }

            $draft->forceFill([
                'status' => DraftStatus::Confirmed,
                'transaction_id' => $transaction->id,
                'confirmed_at' => now(),
                'state' => null,
            ])->save();

            app(LogActivity::class)->handle($workspace, $user, 'capture.confirmed', $transaction, [
                'source' => $draft->source->label(),
                'amount' => Money::format($amount),
            ]);

            return $transaction;
        });
    }

    private function recordLearning(int $workspaceId, string $note, int $categoryId, int $accountId): void
    {
        $tokens = array_slice($this->categoryGuesser->tokenize($note), 0, 4);
        foreach ($tokens as $token) {
            $existing = CaptureLearning::query()
                ->where('workspace_id', $workspaceId)
                ->where('token', $token)
                ->first();

            if ($existing !== null) {
                $existing->forceFill([
                    'category_id' => $categoryId,
                    'account_id' => $accountId,
                    'hits' => $existing->hits + 1,
                    'last_used_at' => now(),
                ])->save();
            } else {
                CaptureLearning::query()->create([
                    'workspace_id' => $workspaceId,
                    'token' => $token,
                    'category_id' => $categoryId,
                    'account_id' => $accountId,
                    'hits' => 1,
                    'last_used_at' => now(),
                ]);
            }
        }
    }
}
