<?php

namespace Tests\Feature;

use App\Enums\CategoryType;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Queries\BudgetProgressQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BudgetTest extends TestCase
{
    use RefreshDatabase;

    public function test_budget_calculates_spent_remaining_and_status(): void
    {
        $user = User::factory()->create(['period_start_day' => 1]);
        $account = Account::factory()->for($user)->create(['balance' => 1_000_000]);
        $food = Category::factory()->for($user)->create(['type' => CategoryType::Expense, 'name' => 'Makan']);

        $this->actingAs($user)->post(route('budgets.store'), [
            'category_id' => $food->id,
            'amount' => 500_000,
        ])->assertRedirect();

        Transaction::factory()->for($user)->for($account)->for($food)->create([
            'type' => TransactionType::Expense,
            'amount' => 400_000,
            'occurred_on' => now($user->timezone)->toDateString(),
        ]);

        $progress = app(BudgetProgressQuery::class)->forUser($user);
        $this->assertCount(1, $progress);
        $this->assertSame(400_000, $progress[0]['spent']);
        $this->assertSame(100_000, $progress[0]['remaining']);
        $this->assertSame(80, $progress[0]['percentage']);
        $this->assertSame('warning', $progress[0]['status']);
    }

    public function test_upsert_total_budget_updates_existing_null_category_budget(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('budgets.store'), [
            'category_id' => null,
            'amount' => 2_000_000,
        ])->assertRedirect();

        $this->actingAs($user)->post(route('budgets.store'), [
            'category_id' => null,
            'amount' => 2_500_000,
        ])->assertRedirect();

        $this->assertSame(1, Budget::query()->where('user_id', $user->id)->whereNull('category_id')->count());
        $this->assertSame(2_500_000, Budget::query()->where('user_id', $user->id)->first()?->amount);
    }

    public function test_user_cannot_delete_another_users_budget(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $budget = Budget::query()->create([
            'user_id' => $owner->id,
            'category_id' => null,
            'amount' => 1_000_000,
        ]);

        $this->actingAs($other)
            ->delete(route('budgets.destroy', $budget))
            ->assertForbidden();
    }
}
