<?php

namespace App\Actions\Savings;

use App\Actions\Activity\LogActivity;
use App\Enums\SavingGoalStatus;
use App\Models\SavingGoal;
use App\Models\User;
use App\Models\Workspace;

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
    public function handle(User $actor, Workspace $workspace, array $data): SavingGoal
    {
        $goal = SavingGoal::query()->create([
            'workspace_id' => $workspace->id,
            'user_id' => $actor->id,
            'name' => $data['name'],
            'target_amount' => $data['target_amount'],
            'current_amount' => 0,
            'target_date' => $data['target_date'] ?? null,
            'icon' => $data['icon'] ?? 'saving',
            'color' => $data['color'] ?? '#5B7F3A',
            'status' => SavingGoalStatus::Active,
        ]);

        app(LogActivity::class)->handle($workspace, $actor, 'saving_goal.created', $goal, [
            'name' => $goal->name,
        ]);

        return $goal;
    }
}
