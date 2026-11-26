<?php

namespace Database\Factories;

use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    protected $model = Transaction::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'account_id' => Account::factory(),
            'to_account_id' => null,
            'category_id' => Category::factory(),
            'type' => TransactionType::Expense,
            'amount' => fake()->numberBetween(5_000, 250_000),
            'occurred_on' => now()->toDateString(),
            'note' => fake()->optional()->sentence(3),
            'is_scheduled' => false,
        ];
    }
}
