<?php

namespace Tests\Feature;

use App\Enums\CategoryType;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_income_expense_and_transfer_update_account_balances_atomically(): void
    {
        $user = User::factory()->create();
        $cash = Account::factory()->for($user)->create(['initial_balance' => 100_000, 'balance' => 100_000]);
        $bank = Account::factory()->for($user)->create(['initial_balance' => 500_000, 'balance' => 500_000]);
        $salary = Category::factory()->for($user)->create(['type' => CategoryType::Income]);
        $food = Category::factory()->for($user)->create(['type' => CategoryType::Expense]);

        $this->actingAs($user)->post(route('transactions.store'), [
            'type' => TransactionType::Income->value,
            'account_id' => $bank->id,
            'category_id' => $salary->id,
            'amount' => 1_000_000,
            'occurred_on' => now($user->timezone)->toDateString(),
        ])->assertRedirect();

        $this->actingAs($user)->post(route('transactions.store'), [
            'type' => TransactionType::Expense->value,
            'account_id' => $cash->id,
            'category_id' => $food->id,
            'amount' => 25_000,
            'occurred_on' => now($user->timezone)->toDateString(),
        ])->assertRedirect();

        $this->actingAs($user)->post(route('transactions.store'), [
            'type' => TransactionType::Transfer->value,
            'account_id' => $bank->id,
            'to_account_id' => $cash->id,
            'amount' => 200_000,
            'occurred_on' => now($user->timezone)->toDateString(),
        ])->assertRedirect();

        $this->assertSame(1_300_000, $bank->fresh()?->balance);
        $this->assertSame(275_000, $cash->fresh()?->balance);

        $this->artisan('accounts:reconcile', ['--user' => $user->id, '--dry-run' => true])
            ->expectsOutput('All account balances are consistent.')
            ->assertSuccessful();
    }

    public function test_idempotency_key_prevents_duplicate_transaction_and_double_balance_mutation(): void
    {
        $user = User::factory()->create();
        $cash = Account::factory()->for($user)->create(['initial_balance' => 100_000, 'balance' => 100_000]);
        $food = Category::factory()->for($user)->create(['type' => CategoryType::Expense]);

        $payload = [
            'type' => TransactionType::Expense->value,
            'account_id' => $cash->id,
            'category_id' => $food->id,
            'amount' => 30_000,
            'occurred_on' => now($user->timezone)->toDateString(),
            'idempotency_key' => 'req-uuid-1234',
        ];

        $this->actingAs($user)->post(route('transactions.store'), $payload)->assertRedirect();
        $this->actingAs($user)->post(route('transactions.store'), $payload)->assertRedirect();

        $this->assertSame(1, Transaction::query()->where('user_id', $user->id)->count());
        $this->assertSame(70_000, $cash->fresh()?->balance);
    }

    public function test_update_and_delete_transaction_recalculate_balance(): void
    {
        $user = User::factory()->create();
        $cash = Account::factory()->for($user)->create(['initial_balance' => 100_000, 'balance' => 100_000]);
        $bank = Account::factory()->for($user)->create(['initial_balance' => 200_000, 'balance' => 200_000]);
        $food = Category::factory()->for($user)->create(['type' => CategoryType::Expense]);

        $this->actingAs($user)->post(route('transactions.store'), [
            'type' => TransactionType::Expense->value,
            'account_id' => $cash->id,
            'category_id' => $food->id,
            'amount' => 40_000,
            'occurred_on' => now($user->timezone)->toDateString(),
        ]);

        $transaction = Transaction::query()->where('user_id', $user->id)->firstOrFail();

        $this->actingAs($user)->put(route('transactions.update', $transaction), [
            'account_id' => $bank->id,
            'amount' => 50_000,
        ])->assertRedirect();

        $this->assertSame(100_000, $cash->fresh()?->balance);
        $this->assertSame(150_000, $bank->fresh()?->balance);

        $this->actingAs($user)->delete(route('transactions.destroy', $transaction))->assertRedirect();

        $this->assertSame(200_000, $bank->fresh()?->balance);
    }

    public function test_transfer_to_archived_account_is_rejected(): void
    {
        $user = User::factory()->create();
        $cash = Account::factory()->for($user)->create(['balance' => 100_000]);
        $archived = Account::factory()->for($user)->create(['archived_at' => now()]);

        $this->actingAs($user)->post(route('transactions.store'), [
            'type' => TransactionType::Transfer->value,
            'account_id' => $cash->id,
            'to_account_id' => $archived->id,
            'amount' => 10_000,
            'occurred_on' => now($user->timezone)->toDateString(),
        ])->assertSessionHasErrors('to_account_id');
    }

    public function test_user_cannot_access_or_use_another_users_transaction_or_account(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $account = Account::factory()->for($owner)->create();
        $category = Category::factory()->for($owner)->create(['type' => CategoryType::Expense]);
        $transaction = Transaction::factory()->for($owner)->for($account)->for($category)->create();

        $this->actingAs($other)
            ->delete(route('transactions.destroy', $transaction))
            ->assertForbidden();

        $this->actingAs($other)
            ->post(route('transactions.store'), [
                'type' => TransactionType::Expense->value,
                'account_id' => $account->id,
                'category_id' => $category->id,
                'amount' => 10_000,
                'occurred_on' => now($other->timezone)->toDateString(),
            ])
            ->assertSessionHasErrors(['account_id', 'category_id']);
    }
}
