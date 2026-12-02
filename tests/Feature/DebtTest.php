<?php

namespace Tests\Feature;

use App\Enums\DebtDirection;
use App\Enums\DebtStatus;
use App\Enums\WorkspaceRole;
use App\Models\Account;
use App\Models\Debt;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWorkspaces;
use Tests\TestCase;

class DebtTest extends TestCase
{
    use CreatesWorkspaces, RefreshDatabase;

    public function test_create_payable_with_account_credits_balance_and_paying_reduces_remaining(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create(['initial_balance' => 100_000, 'balance' => 100_000]);

        $this->actingAs($user)->post(route('debts.store'), [
            'direction' => DebtDirection::Payable->value,
            'counterparty' => 'Budi',
            'principal' => 500_000,
            'started_on' => now($user->timezone)->toDateString(),
            'account_id' => $account->id,
        ])->assertRedirect();

        $debt = Debt::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame(600_000, $account->fresh()?->balance);
        $this->assertSame(500_000, $debt->remaining);

        $this->actingAs($user)->post(route('debts.pay', $debt), [
            'account_id' => $account->id,
            'amount' => 500_000,
            'occurred_on' => now($user->timezone)->toDateString(),
        ])->assertRedirect();

        $debt->refresh();
        $this->assertSame(0, $debt->remaining);
        $this->assertSame(DebtStatus::Paid, $debt->status);
        $this->assertSame(100_000, $account->fresh()?->balance);
    }

    public function test_payment_exceeding_remaining_is_rejected(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create(['balance' => 500_000]);

        $this->actingAs($user)->post(route('debts.store'), [
            'direction' => DebtDirection::Receivable->value,
            'counterparty' => 'Siti',
            'principal' => 200_000,
            'started_on' => now($user->timezone)->toDateString(),
        ]);

        $debt = Debt::query()->where('user_id', $user->id)->firstOrFail();

        $this->actingAs($user)->post(route('debts.pay', $debt), [
            'account_id' => $account->id,
            'amount' => 250_000,
            'occurred_on' => now($user->timezone)->toDateString(),
        ])->assertSessionHasErrors('amount');
    }

    public function test_user_cannot_access_another_users_debt(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $debt = Debt::query()->create([
            'workspace_id' => $owner->current_workspace_id,
            'user_id' => $owner->id,
            'direction' => DebtDirection::Payable,
            'counterparty' => 'Andi',
            'principal' => 100_000,
            'remaining' => 100_000,
            'started_on' => now()->toDateString(),
            'status' => DebtStatus::Active,
        ]);

        $this->actingAs($other)->get(route('debts.show', $debt))->assertForbidden();
        $this->actingAs($other)->post(route('debts.settle', $debt))->assertForbidden();
    }

    public function test_workspace_member_can_record_debt_payment_but_cannot_create_or_settle_debt(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $shared = Workspace::factory()->family()->for($owner, 'owner')->create();
        $this->memberOf($shared, $owner, WorkspaceRole::Owner);

        $account = Account::factory()->for($owner)->forWorkspace($shared)->create(['initial_balance' => 500_000, 'balance' => 500_000]);
        $debt = Debt::query()->create([
            'workspace_id' => $shared->id,
            'user_id' => $owner->id,
            'direction' => DebtDirection::Payable,
            'counterparty' => 'Budi',
            'principal' => 300_000,
            'remaining' => 300_000,
            'started_on' => now()->toDateString(),
            'status' => DebtStatus::Active,
        ]);

        $this->actingAsMember($shared, $member, WorkspaceRole::Member)
            ->post(route('debts.store'), [
                'direction' => DebtDirection::Payable->value,
                'counterparty' => 'Cici',
                'principal' => 100_000,
                'started_on' => now()->toDateString(),
            ])
            ->assertForbidden();

        $this->actingAsMember($shared, $member, WorkspaceRole::Member)
            ->post(route('debts.settle', $debt))
            ->assertForbidden();

        $this->actingAsMember($shared, $member, WorkspaceRole::Member)
            ->post(route('debts.pay', $debt), [
                'account_id' => $account->id,
                'amount' => 100_000,
                'occurred_on' => now()->toDateString(),
            ])
            ->assertRedirect();

        $this->assertSame(200_000, $debt->fresh()?->remaining);
        $this->assertSame($member->id, Transaction::query()->inWorkspace($shared)->where('debt_id', $debt->id)->first()?->user_id);
    }
}
