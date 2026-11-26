<?php

namespace App\Actions\Savings;

use App\Enums\SavingGoalStatus;
use App\Models\SavingGoal;
use App\Models\User;

final class CreateSavingGoal
{
    /**
     * @param  array{
     *     name: string,
     *     target_amount: int,
     *     target_date?: string|null,
     *     icon?: string,
     *     color?: string,
     * }  $data
     */
    public function handle(User $user, array $data): SavingGoal
    {
        return SavingGoal::query()->create([
            'user_id' => $user->id,
            'name' => $data['name'],
            'target_amount' => $data['target_amount'],
            'current_amount' => 0,
            'target_date' => $data['target_date'] ?? null,
            'icon' => $data['icon'] ?? 'saving',
            'color' => $data['color'] ?? '#5B7F3A',
            'status' => SavingGoalStatus::Active,
        ]);
    }
}
