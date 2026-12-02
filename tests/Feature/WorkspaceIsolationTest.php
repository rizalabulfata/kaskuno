<?php

namespace Tests\Feature;

use App\Enums\CategoryType;
use App\Enums\DebtDirection;
use App\Enums\DebtStatus;
use App\Enums\RecurringFrequency;
use App\Enums\SavingEntryType;
use App\Enums\SavingGoalStatus;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Debt;
use App\Models\RecurringRule;
use App\Models\SavingGoal;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesWorkspaces;
use Tests\TestCase;

class WorkspaceIsolationTest extends TestCase
{
    use CreatesWorkspaces, RefreshDatabase;

    public function test_user_in_workspace_b_cannot_read_or_mutate_workspace_a_records(): void
    {
        $ownerA = User::factory()->create();
        $userB = User::factory()->create();
        $wsA = $this->workspaceFor($ownerA);
        $wsB = $this->workspaceFor($userB);

        $accountA = Account::factory()->for($ownerA)->forWorkspace($wsA)->create([
            'name' => 'Rahasia A',
            'initial_balance' => 500_000,
            'balance' => 500_000,
        ]);
        $categoryA = Category::factory()->for($ownerA)->forWorkspace($wsA)->create([
            'type' => CategoryType::Expense,
            'name' => 'Kategori A',
        ]);
        $targetCatA = Category::factory()->for($ownerA)->forWorkspace($wsA)->create([
            'type' => CategoryType::Expense,
            'name' => 'Kategori Target A',
        ]);
        $targetCatB = Category::factory()->for($userB)->forWorkspace($wsB)->create([
            'type' => CategoryType::Expense,
            'name' => 'Kategori Target B',
        ]);
        $transactionA = Transaction::factory()
            ->for($ownerA)
            ->for($accountA)
            ->for($categoryA)
            ->forWorkspace($wsA)
            ->create(['note' => 'Transaksi A']);
        $budgetA = Budget::query()->create([
            'workspace_id' => $wsA->id,
            'user_id' => $ownerA->id,
            'category_id' => $categoryA->id,
            'amount' => 1_000_000,
        ]);
        $debtA = Debt::query()->create([
            'workspace_id' => $wsA->id,
            'user_id' => $ownerA->id,
            'direction' => DebtDirection::Payable,
            'counterparty' => 'Pihak A',
            'principal' => 200_000,
            'remaining' => 200_000,
            'started_on' => now()->toDateString(),
            'status' => DebtStatus::Active,
        ]);
        $savingA = SavingGoal::query()->create([
            'workspace_id' => $wsA->id,
            'user_id' => $ownerA->id,
            'name' => 'Tabungan A',
            'target_amount' => 2_000_000,
            'current_amount' => 100_000,
            'status' => SavingGoalStatus::Active,
        ]);
        $ruleA = RecurringRule::query()->create([
            'workspace_id' => $wsA->id,
            'user_id' => $ownerA->id,
            'type' => TransactionType::Expense,
            'account_id' => $accountA->id,
            'category_id' => $categoryA->id,
            'amount' => 50_000,
            'frequency' => RecurringFrequency::Monthly,
            'interval' => 1,
            'starts_on' => now()->toDateString(),
            'next_run_on' => now()->toDateString(),
            'auto_post' => true,
            'is_active' => true,
        ]);

        // Mutating/show routes targeting Workspace A records must return 403 for User B.
        $this->actingAs($userB)->put(route('accounts.update', $accountA), ['name' => 'Hack'])->assertForbidden();
        $this->actingAs($userB)->post(route('accounts.archive', $accountA))->assertForbidden();
        $this->actingAs($userB)->delete(route('accounts.destroy', $accountA))->assertForbidden();

        $this->actingAs($userB)->put(route('categories.update', $categoryA), ['name' => 'Hack'])->assertForbidden();
        $this->actingAs($userB)->post(route('categories.archive', $categoryA))->assertForbidden();
        $this->actingAs($userB)->post(route('categories.merge', $categoryA), ['target_category_id' => $targetCatA->id])->assertSessionHasErrors('target_category_id');
        $this->actingAs($userB)->post(route('categories.merge', $categoryA), ['target_category_id' => $targetCatB->id])->assertForbidden();
        $this->actingAs($userB)->delete(route('categories.destroy', $categoryA))->assertForbidden();

        $this->actingAs($userB)->put(route('transactions.update', $transactionA), ['amount' => 99_999])->assertForbidden();
        $this->actingAs($userB)->delete(route('transactions.destroy', $transactionA))->assertForbidden();

        $this->actingAs($userB)->delete(route('budgets.destroy', $budgetA))->assertForbidden();

        $this->actingAs($userB)->get(route('debts.show', $debtA))->assertForbidden();
        $this->actingAs($userB)->post(route('debts.pay', $debtA), [
            'account_id' => $accountA->id,
            'amount' => 10_000,
            'occurred_on' => now()->toDateString(),
        ])->assertForbidden();
        $this->actingAs($userB)->post(route('debts.settle', $debtA))->assertForbidden();

        $this->actingAs($userB)->post(route('savings.entries.store', $savingA), [
            'type' => SavingEntryType::Deposit->value,
            'amount' => 10_000,
            'occurred_on' => now()->toDateString(),
        ])->assertForbidden();
        $this->actingAs($userB)->delete(route('savings.destroy', $savingA))->assertForbidden();

        $this->actingAs($userB)->delete(route('recurring.destroy', $ruleA))->assertForbidden();

        // Listing, dashboard, report, and export routes for User B must return zero Workspace A records.
        $this->actingAs($userB)->get(route('dashboard'))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('totalBalance', 0)
            ->has('recentTransactions', 0)
        );
        $this->actingAs($userB)->get(route('accounts.index'))->assertOk()->assertInertia(fn (Assert $page) => $page->has('accounts', 0));
        $this->actingAs($userB)->get(route('categories.index'))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->has('categories', 1)
            ->where('categories.0.name', 'Kategori Target B')
        );
        $this->actingAs($userB)->get(route('transactions.index'))->assertOk()->assertInertia(fn (Assert $page) => $page->has('transactions', 0));
        $this->actingAs($userB)->get(route('budgets.index'))->assertOk()->assertInertia(fn (Assert $page) => $page->has('budgets', 0));
        $this->actingAs($userB)->get(route('debts.index'))->assertOk()->assertInertia(fn (Assert $page) => $page->has('debts', 0));
        $this->actingAs($userB)->get(route('savings.index'))->assertOk()->assertInertia(fn (Assert $page) => $page->has('goals', 0));
        $this->actingAs($userB)->get(route('recurring.index'))->assertOk()->assertInertia(fn (Assert $page) => $page->has('rules', 0));

        $this->actingAs($userB)->get(route('reports.index'))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('report.net_worth.total', 0)
            ->where('report.period.income', 0)
            ->where('report.period.expense', 0)
        );

        $csvResponse = $this->actingAs($userB)->get(route('reports.export'))->assertOk();
        $this->assertStringNotContainsString('Transaksi A', $csvResponse->streamedContent());

        $jsonResponse = $this->actingAs($userB)->get(route('settings.export'))->assertOk();
        $this->assertStringNotContainsString('Rahasia A', $jsonResponse->streamedContent());
    }
}
