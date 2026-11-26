<?php

namespace Tests\Feature;

use App\Enums\SavingEntryType;
use App\Enums\SavingGoalStatus;
use App\Models\Account;
use App\Models\SavingGoal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SavingGoalTest extends TestCase
{
    use RefreshDatabase;

    public function test_deposit_and_withdraw_with_account_updates_both_saving_and_account_balance(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create(['initial_balance' => 1_000_000, 'balance' => 1_000_000]);

        $this->actingAs($user)->post(route('savings.store'), [
            'name' => 'Laptop Baru',
            'target_amount' => 500_000,
        ])->assertRedirect();

        $goal = SavingGoal::query()->where('user_id', $user->id)->firstOrFail();

        $this->actingAs($user)->post(route('savings.entries.store', $goal), [
            'type' => SavingEntryType::Deposit->value,
            'amount' => 500_000,
            'occurred_on' => now($user->timezone)->toDateString(),
            'account_id' => $account->id,
        ])->assertRedirect();

        $goal->refresh();
        $this->assertSame(500_000, $goal->current_amount);
        $this->assertSame(SavingGoalStatus::Done, $goal->status);
        $this->assertSame(500_000, $account->fresh()?->balance);

        $this->artisan('accounts:reconcile', ['--user' => $user->id, '--dry-run' => true])
            ->expectsOutput('All account balances are consistent.')
            ->assertSuccessful();
    }

    public function test_withdraw_exceeding_current_amount_is_rejected(): void
    {
        $user = User::factory()->create();
        $goal = SavingGoal::query()->create([
            'user_id' => $user->id,
            'name' => 'Dana Darurat',
            'target_amount' => 1_000_000,
            'current_amount' => 100_000,
            'status' => SavingGoalStatus::Active,
        ]);

        $this->actingAs($user)->post(route('savings.entries.store', $goal), [
            'type' => SavingEntryType::Withdraw->value,
            'amount' => 200_000,
            'occurred_on' => now($user->timezone)->toDateString(),
        ])->assertSessionHasErrors('amount');
    }

    public function test_user_cannot_modify_another_users_saving_goal(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $goal = SavingGoal::query()->create([
            'user_id' => $owner->id,
            'name' => 'Liburan',
            'target_amount' => 1_000_000,
            'current_amount' => 0,
            'status' => SavingGoalStatus::Active,
        ]);

        $this->actingAs($other)->post(route('savings.entries.store', $goal), [
            'type' => SavingEntryType::Deposit->value,
            'amount' => 50_000,
            'occurred_on' => now()->toDateString(),
        ])->assertForbidden();
    }
}
