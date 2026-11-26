<?php

namespace Tests\Feature;

use App\Enums\DebtDirection;
use App\Enums\DebtStatus;
use App\Models\Account;
use App\Models\Debt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DebtTest extends TestCase
{
    use RefreshDatabase;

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
}
