<?php

namespace App\Console\Commands;

use App\Enums\WorkspaceType;
use App\Models\Account;
use App\Models\Workspace;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ReconcileAccountsCommand extends Command
{
    protected $signature = 'accounts:reconcile {--workspace= : Reconcile accounts for a specific workspace ID} {--user= : Reconcile accounts for a user personal workspace} {--dry-run : Only report discrepancies without updating}';

    protected $description = 'Recalculate and reconcile cached account balances from transactions and saving entries';

    public function handle(): int
    {
        $workspaceId = $this->option('workspace');
        $userId = $this->option('user');
        $dryRun = (bool) $this->option('dry-run');

        $query = Account::query();
        if ($workspaceId !== null) {
            $query->inWorkspace((int) $workspaceId);
        } elseif ($userId !== null) {
            $personal = Workspace::query()
                ->where('owner_id', (int) $userId)
                ->where('type', WorkspaceType::Personal->value)
                ->first();

            if ($personal !== null) {
                $query->inWorkspace($personal);
            } else {
                $query->where('user_id', (int) $userId);
            }
        }

        $mismatches = 0;

        $query->chunkById(100, function ($accounts) use (&$mismatches, $dryRun): void {
            foreach ($accounts as $account) {
                $expected = $this->calculateExpectedBalance($account);

                if ($expected !== $account->balance) {
                    $mismatches++;
                    $this->warn("Account #{$account->id} ({$account->name}): cached={$account->balance}, expected={$expected}");

                    if (! $dryRun) {
                        DB::transaction(function () use ($account, $expected): void {
                            Account::query()
                                ->whereKey($account->id)
                                ->lockForUpdate()
                                ->update(['balance' => $expected]);
                        });
                    }
                }
            }
        });

        if ($mismatches === 0) {
            $this->info('All account balances are consistent.');
        } elseif ($dryRun) {
            $this->warn("Found {$mismatches} account balance mismatch(es) (dry-run).");
        } else {
            $this->info("Reconciled {$mismatches} account balance(s).");
        }

        return self::SUCCESS;
    }

    private function calculateExpectedBalance(Account $account): int
    {
        $balance = $account->initial_balance;

        if (Schema::hasTable('transactions')) {
            $income = (int) DB::table('transactions')
                ->where('account_id', $account->id)
                ->where('type', 'income')
                ->sum('amount');

            $expense = (int) DB::table('transactions')
                ->where('account_id', $account->id)
                ->where('type', 'expense')
                ->sum('amount');

            $transferOut = (int) DB::table('transactions')
                ->where('account_id', $account->id)
                ->where('type', 'transfer')
                ->sum('amount');

            $transferIn = (int) DB::table('transactions')
                ->where('to_account_id', $account->id)
                ->where('type', 'transfer')
                ->sum('amount');

            $balance += $income - $expense + $transferIn - $transferOut;
        }

        if (Schema::hasTable('saving_entries')) {
            $deposits = (int) DB::table('saving_entries')
                ->where('account_id', $account->id)
                ->where('type', 'deposit')
                ->sum('amount');

            $withdraws = (int) DB::table('saving_entries')
                ->where('account_id', $account->id)
                ->where('type', 'withdraw')
                ->sum('amount');

            $balance += $withdraws - $deposits;
        }

        return $balance;
    }
}
