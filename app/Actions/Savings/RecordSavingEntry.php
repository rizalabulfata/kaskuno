<?php

namespace App\Actions\Savings;

use App\Actions\Activity\LogActivity;
use App\Enums\SavingEntryType;
use App\Enums\SavingGoalStatus;
use App\Models\Account;
use App\Models\SavingEntry;
use App\Models\SavingGoal;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RecordSavingEntry
{
    /**
     * @param  array{
     *     type: SavingEntryType|string,
     *     amount: int,
     *     occurred_on: string,
     *     account_id?: int|null,
     *     note?: string|null,
     * }  $data
     *
     * @throws ValidationException
     */
    public function handle(SavingGoal $goal, array $data): SavingEntry
    {
        $type = $data['type'] instanceof SavingEntryType
            ? $data['type']
            : SavingEntryType::from($data['type']);

        return DB::transaction(function () use ($goal, $data, $type): SavingEntry {
            /** @var SavingGoal $lockedGoal */
            $lockedGoal = SavingGoal::query()->whereKey($goal->id)->lockForUpdate()->firstOrFail();

            if ($type === SavingEntryType::Withdraw && $data['amount'] > $lockedGoal->current_amount) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal penarikan melebihi saldo tabungan.',
                ]);
            }

            $accountId = $data['account_id'] ?? null;
            if ($accountId !== null) {
                /** @var Account|null $account */
                $account = Account::query()
                    ->inWorkspace($lockedGoal->workspace_id)
                    ->whereKey($accountId)
                    ->lockForUpdate()
                    ->first();

                if ($account === null || $account->isArchived()) {
                    throw ValidationException::withMessages([
                        'account_id' => 'Akun tidak ditemukan atau sudah diarsipkan.',
                    ]);
                }

                if ($type === SavingEntryType::Deposit) {
                    $account->decrement('balance', $data['amount']);
                } else {
                    $account->increment('balance', $data['amount']);
                }
            }

            $entry = SavingEntry::query()->create([
                'saving_goal_id' => $lockedGoal->id,
                'account_id' => $accountId,
                'type' => $type,
                'amount' => $data['amount'],
                'occurred_on' => $data['occurred_on'],
                'note' => $data['note'] ?? null,
            ]);

            if ($type === SavingEntryType::Deposit) {
                $lockedGoal->current_amount += $data['amount'];
                if ($lockedGoal->current_amount >= $lockedGoal->target_amount) {
                    $lockedGoal->status = SavingGoalStatus::Done;
                }
            } else {
                $lockedGoal->current_amount -= $data['amount'];
                if ($lockedGoal->current_amount < $lockedGoal->target_amount && $lockedGoal->status === SavingGoalStatus::Done) {
                    $lockedGoal->status = SavingGoalStatus::Active;
                }
            }

            $lockedGoal->save();

            app(LogActivity::class)->handle($lockedGoal->workspace_id, auth()->user(), 'saving_entry.recorded', $entry, [
                'entry_type' => $type === SavingEntryType::Deposit ? 'setoran' : 'penarikan',
                'name' => $lockedGoal->name,
                'amount' => Money::format($data['amount']),
            ]);

            return $entry;
        });
    }
}
