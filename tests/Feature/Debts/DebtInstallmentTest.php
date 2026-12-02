<?php

namespace Tests\Feature\Debts;

use App\Enums\DebtKind;
use App\Enums\DebtStatus;
use App\Models\Account;
use App\Models\Debt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWorkspaces;
use Tests\TestCase;

class DebtInstallmentTest extends TestCase
{
    use CreatesWorkspaces;
    use RefreshDatabase;

    public function test_can_create_paylater_installment_debt_and_pay_monthly(): void
    {
        $user = User::factory()->create();
        $workspace = $this->workspaceFor($user);
        $account = Account::factory()->for($workspace)->for($user)->create([
            'name' => 'BCA',
            'balance' => 5_000_000,
        ]);

        $this->actingAs($user)
            ->post('/debts', [
                'direction' => 'payable',
                'kind' => DebtKind::Paylater->value,
                'counterparty' => 'SPayLater',
                'principal' => 3_000_000,
                'started_on' => '2026-11-10',
                'installment_count' => 6,
                'installment_amount' => 550_000,
                'installment_day' => 25,
            ])
            ->assertRedirect();

        /** @var Debt $debt */
        $debt = Debt::query()->firstOrFail();
        $this->assertSame(DebtKind::Paylater, $debt->kind);
        $this->assertSame(300_000, $debt->interest_amount);
        $this->assertSame(3_300_000, $debt->remaining);
        $this->assertSame(6, $debt->installment_count);
        $this->assertSame(0, $debt->installment_paid_count);
        $this->assertSame(550_000, $debt->installment_amount);
        $this->assertSame(25, $debt->installment_day);
        $this->assertSame('2026-12-25', $debt->due_on?->toDateString());

        $this->actingAs($user)
            ->get("/debts/{$debt->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('debt.kind_label', 'PayLater')
                ->where('debt.is_installment', true)
                ->has('upcoming_schedule', 6)
            );

        // Pay installment 1
        $this->actingAs($user)
            ->post("/debts/{$debt->id}/pay", [
                'account_id' => $account->id,
                'amount' => 550_000,
                'occurred_on' => now($workspace->timezone)->toDateString(),
            ])
            ->assertRedirect();

        $debt->refresh();
        $this->assertSame(2_750_000, $debt->remaining);
        $this->assertSame(1, $debt->installment_paid_count);
        $this->assertSame('2027-01-25', $debt->due_on?->toDateString());
        $this->assertSame(4_450_000, $account->fresh()?->balance);

        $this->assertDatabaseHas('transactions', [
            'debt_id' => $debt->id,
            'amount' => 550_000,
            'note' => 'Cicilan ke-1/6 SPayLater',
        ]);

        // Settle remaining
        $this->actingAs($user)
            ->post("/debts/{$debt->id}/settle")
            ->assertRedirect();

        $debt->refresh();
        $this->assertSame(DebtStatus::Paid, $debt->status);
        $this->assertSame(0, $debt->remaining);
        $this->assertSame(6, $debt->installment_paid_count);
    }

    public function test_rejects_invalid_debt_kind_or_installment_day(): void
    {
        $user = User::factory()->create();
        $this->workspaceFor($user);

        $this->actingAs($user)
            ->post('/debts', [
                'direction' => 'payable',
                'kind' => 'invalid_kind',
                'counterparty' => 'Kartu Kredit',
                'principal' => 1_000_000,
                'started_on' => '2026-11-10',
                'installment_day' => 35,
            ])
            ->assertSessionHasErrors(['kind', 'installment_day']);
    }
}
