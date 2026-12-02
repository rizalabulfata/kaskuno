<?php

namespace Tests\Feature;

use App\Enums\SavingEntryType;
use App\Enums\SavingGoalStatus;
use App\Enums\WorkspaceRole;
use App\Models\Account;
use App\Models\SavingGoal;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWorkspaces;
use Tests\TestCase;

class SavingGoalTest extends TestCase
{
    use CreatesWorkspaces, RefreshDatabase;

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
            'workspace_id' => $user->current_workspace_id,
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
            'workspace_id' => $owner->current_workspace_id,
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

    public function test_saving_entry_rejects_other_workspace_account_and_allows_member_entry(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $outsider = User::factory()->create();
        $shared = Workspace::factory()->family()->for($owner, 'owner')->create();
        $this->memberOf($shared, $owner, WorkspaceRole::Owner);

        $outsiderAccount = Account::factory()->for($outsider)->create(['initial_balance' => 500_000, 'balance' => 500_000]);
        $sharedAccount = Account::factory()->for($owner)->forWorkspace($shared)->create(['initial_balance' => 500_000, 'balance' => 500_000]);

        $goal = SavingGoal::query()->create([
            'workspace_id' => $shared->id,
            'user_id' => $owner->id,
            'name' => 'Laptop Tim',
            'target_amount' => 2_000_000,
            'current_amount' => 500_000,
            'status' => SavingGoalStatus::Active,
        ]);

        $this->actingAsMember($shared, $member, WorkspaceRole::Member)
            ->post(route('savings.store'), [
                'name' => 'Forbidden Goal',
                'target_amount' => 1_000_000,
            ])
            ->assertForbidden();

        $this->actingAsMember($shared, $member, WorkspaceRole::Member)
            ->post(route('savings.entries.store', $goal), [
                'type' => SavingEntryType::Withdraw->value,
                'account_id' => $outsiderAccount->id,
                'amount' => 100_000,
                'occurred_on' => now()->toDateString(),
            ])
            ->assertSessionHasErrors('account_id');

        $this->actingAsMember($shared, $member, WorkspaceRole::Member)
            ->post(route('savings.entries.store', $goal), [
                'type' => SavingEntryType::Deposit->value,
                'account_id' => $sharedAccount->id,
                'amount' => 250_000,
                'occurred_on' => now()->toDateString(),
            ])
            ->assertRedirect();

        $this->assertSame(750_000, $goal->fresh()?->current_amount);
        $this->assertSame(250_000, $sharedAccount->fresh()?->balance);
    }
}
