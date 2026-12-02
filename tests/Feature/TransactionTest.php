<?php

namespace Tests\Feature;

use App\Enums\CategoryType;
use App\Enums\TransactionType;
use App\Enums\WorkspaceRole;
use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesWorkspaces;
use Tests\TestCase;

class TransactionTest extends TestCase
{
    use CreatesWorkspaces, RefreshDatabase;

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
            ->put(route('transactions.update', $transaction), [
                'amount' => 50_000,
            ])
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

    public function test_updating_transaction_type_category_date_and_note_recalculates_balances(): void
    {
        $user = User::factory()->create();
        $cash = Account::factory()->for($user)->create(['initial_balance' => 100_000, 'balance' => 100_000]);
        $food = Category::factory()->for($user)->create(['type' => CategoryType::Expense]);
        $salary = Category::factory()->for($user)->create(['type' => CategoryType::Income]);
        $today = now($user->timezone)->toDateString();
        $yesterday = now($user->timezone)->subDay()->toDateString();

        $this->actingAs($user)->post(route('transactions.store'), [
            'type' => TransactionType::Expense->value,
            'account_id' => $cash->id,
            'category_id' => $food->id,
            'amount' => 25_000,
            'occurred_on' => $today,
            'note' => 'Makan siang',
        ])->assertRedirect();

        $this->assertSame(75_000, $cash->fresh()?->balance);

        $transaction = Transaction::query()->where('user_id', $user->id)->firstOrFail();

        $this->actingAs($user)->put(route('transactions.update', $transaction), [
            'type' => TransactionType::Income->value,
            'account_id' => $cash->id,
            'category_id' => $salary->id,
            'amount' => 50_000,
            'occurred_on' => $yesterday,
            'note' => 'Bonus proyek',
        ])->assertRedirect();

        $this->assertSame(150_000, $cash->fresh()?->balance);

        $updated = $transaction->fresh();
        $this->assertNotNull($updated);
        $this->assertSame(TransactionType::Income, $updated->type);
        $this->assertSame($salary->id, $updated->category_id);
        $this->assertSame(50_000, $updated->amount);
        $this->assertSame($yesterday, $updated->occurred_on->toDateString());
        $this->assertSame('Bonus proyek', $updated->note);
    }

    public function test_updating_transaction_rejects_invalid_amount_or_same_transfer_account(): void
    {
        $user = User::factory()->create();
        $cash = Account::factory()->for($user)->create(['balance' => 100_000]);
        $food = Category::factory()->for($user)->create(['type' => CategoryType::Expense]);
        $transaction = Transaction::factory()->for($user)->for($cash)->for($food)->create();

        $this->actingAs($user)
            ->put(route('transactions.update', $transaction), [
                'amount' => 0,
            ])
            ->assertSessionHasErrors('amount');

        $this->actingAs($user)
            ->put(route('transactions.update', $transaction), [
                'type' => TransactionType::Transfer->value,
                'account_id' => $cash->id,
                'to_account_id' => $cash->id,
            ])
            ->assertSessionHasErrors('to_account_id');
    }

    public function test_workspace_member_can_edit_own_not_others_and_viewer_cannot_create(): void
    {
        $owner = User::factory()->create();
        $memberA = User::factory()->create();
        $memberB = User::factory()->create();
        $viewer = User::factory()->create();

        $shared = Workspace::factory()->family()->for($owner, 'owner')->create();
        $this->memberOf($shared, $owner, WorkspaceRole::Owner);

        $account = Account::factory()->for($owner)->forWorkspace($shared)->create(['initial_balance' => 500_000, 'balance' => 500_000]);
        $category = Category::factory()->for($owner)->forWorkspace($shared)->create(['type' => CategoryType::Expense]);

        $this->actingAsMember($shared, $viewer, WorkspaceRole::Viewer)
            ->post(route('transactions.store'), [
                'type' => TransactionType::Expense->value,
                'account_id' => $account->id,
                'category_id' => $category->id,
                'amount' => 10_000,
                'occurred_on' => now()->toDateString(),
            ])
            ->assertForbidden();

        $this->actingAsMember($shared, $memberA, WorkspaceRole::Member)
            ->post(route('transactions.store'), [
                'type' => TransactionType::Expense->value,
                'account_id' => $account->id,
                'category_id' => $category->id,
                'amount' => 25_000,
                'occurred_on' => now()->toDateString(),
                'note' => 'Oleh A',
            ])
            ->assertRedirect();

        $txA = Transaction::query()->inWorkspace($shared)->where('user_id', $memberA->id)->firstOrFail();

        $this->actingAsMember($shared, $memberB, WorkspaceRole::Member)
            ->put(route('transactions.update', $txA), ['note' => 'Diubah B'])
            ->assertForbidden();

        $this->actingAsMember($shared, $memberB, WorkspaceRole::Member)
            ->delete(route('transactions.destroy', $txA))
            ->assertForbidden();

        $this->actingAsMember($shared, $memberA, WorkspaceRole::Member)
            ->put(route('transactions.update', $txA), ['note' => 'Diubah A'])
            ->assertRedirect();

        $this->assertSame('Diubah A', $txA->fresh()?->note);

        $this->actingAsMember($shared, $memberB, WorkspaceRole::Member)
            ->post(route('transactions.store'), [
                'type' => TransactionType::Expense->value,
                'account_id' => $account->id,
                'category_id' => $category->id,
                'amount' => 15_000,
                'occurred_on' => now()->toDateString(),
                'note' => 'Oleh B',
            ])
            ->assertRedirect();

        $this->actingAsMember($shared, $owner, WorkspaceRole::Owner)
            ->get(route('transactions.index', ['created_by' => $memberA->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('transactions', 1)
                ->where('transactions.0.created_by_id', $memberA->id)
                ->where('transactions.0.created_by_name', $memberA->name)
            );
    }
}
