<?php

namespace Database\Seeders;

use App\Actions\Accounts\CreateAccount;
use App\Actions\Budgets\UpsertBudget;
use App\Actions\Categories\SeedDefaultCategories;
use App\Actions\Debts\CreateDebt;
use App\Actions\Savings\CreateSavingGoal;
use App\Actions\Savings\RecordSavingEntry;
use App\Actions\Transactions\CreateTransaction;
use App\Actions\Workspaces\CreatePersonalWorkspace;
use App\Enums\AccountType;
use App\Enums\CategoryType;
use App\Enums\DebtDirection;
use App\Enums\SavingEntryType;
use App\Enums\TransactionType;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::query()->firstOrCreate(
            ['email' => 'demo@kaskuno.test'],
            [
                'name' => 'Demo KasKuno',
                'password' => bcrypt('password'),
                'email_verified_at' => now(),
                'onboarded_at' => now(),
            ],
        );

        $workspace = $user->personalWorkspace() ?? app(CreatePersonalWorkspace::class)->handle($user);

        app(SeedDefaultCategories::class)->handle($workspace, $user);

        $createAccount = app(CreateAccount::class);
        $cash = $createAccount->handle($user, $workspace, ['name' => 'Dompet Tunai', 'type' => AccountType::Cash, 'initial_balance' => 350_000]);
        $bank = $createAccount->handle($user, $workspace, ['name' => 'Bank BCA', 'type' => AccountType::Bank, 'initial_balance' => 4_500_000]);
        $ewallet = $createAccount->handle($user, $workspace, ['name' => 'GoPay', 'type' => AccountType::Ewallet, 'initial_balance' => 250_000]);

        $salary = Category::query()->inWorkspace($workspace)->where('type', CategoryType::Income->value)->where('name', 'Gaji')->firstOrFail();
        $food = Category::query()->inWorkspace($workspace)->where('type', CategoryType::Expense->value)->where('name', 'Makan & Minum')->firstOrFail();
        $transport = Category::query()->inWorkspace($workspace)->where('type', CategoryType::Expense->value)->where('name', 'Transportasi')->firstOrFail();

        $createTx = app(CreateTransaction::class);
        $today = now('Asia/Jakarta');

        $createTx->handle($user, $workspace, [
            'type' => TransactionType::Income,
            'account_id' => $bank->id,
            'category_id' => $salary->id,
            'amount' => 7_500_000,
            'occurred_on' => $today->subDays(5)->toDateString(),
            'note' => 'Gaji bulanan',
        ]);

        foreach (range(0, 4) as $offset) {
            $createTx->handle($user, $workspace, [
                'type' => TransactionType::Expense,
                'account_id' => $offset % 2 === 0 ? $cash->id : $ewallet->id,
                'category_id' => $offset % 2 === 0 ? $food->id : $transport->id,
                'amount' => 25_000 + ($offset * 10_000),
                'occurred_on' => $today->subDays($offset)->toDateString(),
                'note' => $offset % 2 === 0 ? 'Makan siang' : 'Ojek online',
            ]);
        }

        app(UpsertBudget::class)->handle($user, $workspace, ['category_id' => $food->id, 'amount' => 1_200_000]);
        app(UpsertBudget::class)->handle($user, $workspace, ['category_id' => null, 'amount' => 4_000_000]);

        app(CreateDebt::class)->handle($user, $workspace, [
            'direction' => DebtDirection::Receivable,
            'counterparty' => 'Raka',
            'principal' => 300_000,
            'started_on' => $today->subDays(3)->toDateString(),
            'due_on' => $today->addDays(2)->toDateString(),
        ]);

        $goal = app(CreateSavingGoal::class)->handle($user, $workspace, [
            'name' => 'Dana Darurat',
            'target_amount' => 10_000_000,
            'target_date' => $today->addMonths(6)->toDateString(),
        ]);

        app(RecordSavingEntry::class)->handle($goal, [
            'type' => SavingEntryType::Deposit,
            'amount' => 1_500_000,
            'occurred_on' => $today->toDateString(),
            'account_id' => $bank->id,
        ]);
    }
}
