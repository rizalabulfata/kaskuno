<?php

namespace Database\Factories;

use App\Enums\AccountType;
use App\Models\Account;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Account>
 */
class AccountFactory extends Factory
{
    protected $model = Account::class;

    public function definition(): array
    {
        $initial = fake()->randomElement([0, 100_000, 500_000, 1_500_000]);

        return [
            'workspace_id' => null,
            'user_id' => User::factory(),
            'name' => fake()->randomElement(['Dompet Tunai', 'BCA Utama', 'GoPay', 'OVO', 'Mandiri']),
            'type' => fake()->randomElement(AccountType::cases()),
            'icon' => 'wallet',
            'color' => '#2F7F79',
            'initial_balance' => $initial,
            'balance' => $initial,
            'include_in_total' => true,
            'sort_order' => 0,
            'archived_at' => null,
        ];
    }

    public function forWorkspace(Workspace $workspace): static
    {
        return $this->state(fn (): array => [
            'workspace_id' => $workspace->id,
        ]);
    }
}
