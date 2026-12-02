<?php

namespace Tests\Feature\Transactions;

use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWorkspaces;
use Tests\TestCase;

class TransactionSortTest extends TestCase
{
    use CreatesWorkspaces;
    use RefreshDatabase;

    public function test_transactions_can_be_sorted_by_amount_and_date(): void
    {
        $user = User::factory()->create();
        $workspace = $this->workspaceFor($user);
        $account = Account::factory()->for($workspace)->for($user)->create();
        $category = Category::factory()->for($workspace)->for($user)->create();

        Transaction::factory()->for($workspace)->for($user)->create([
            'type' => TransactionType::Expense,
            'account_id' => $account->id,
            'category_id' => $category->id,
            'amount' => 50_000,
            'occurred_on' => '2026-11-10',
        ]);
        Transaction::factory()->for($workspace)->for($user)->create([
            'type' => TransactionType::Expense,
            'account_id' => $account->id,
            'category_id' => $category->id,
            'amount' => 10_000,
            'occurred_on' => '2026-11-12',
        ]);
        Transaction::factory()->for($workspace)->for($user)->create([
            'type' => TransactionType::Expense,
            'account_id' => $account->id,
            'category_id' => $category->id,
            'amount' => 90_000,
            'occurred_on' => '2026-11-08',
        ]);

        $this->actingAs($user)
            ->get('/transactions?sort=amount&dir=asc')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('filters.sort', 'amount')
                ->where('filters.dir', 'asc')
                ->where('transactions.0.amount', 10_000)
                ->where('transactions.1.amount', 50_000)
                ->where('transactions.2.amount', 90_000)
            );

        $this->actingAs($user)
            ->get('/transactions?sort=amount&dir=desc')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('transactions.0.amount', 90_000)
                ->where('transactions.2.amount', 10_000)
            );

        $this->actingAs($user)
            ->get('/transactions?sort=date&dir=asc')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('transactions.0.occurred_on', '2026-11-08')
                ->where('transactions.2.occurred_on', '2026-11-12')
            );

        $this->actingAs($user)
            ->get('/transactions?sort=invalid&dir=sideways')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('filters.sort', 'date')
                ->where('filters.dir', 'desc')
            );
    }
}
