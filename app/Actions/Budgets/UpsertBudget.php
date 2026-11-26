<?php

namespace App\Actions\Budgets;

use App\Models\Budget;
use App\Models\User;

final class UpsertBudget
{
    /**
     * @param  array{
     *     category_id?: int|null,
     *     amount: int,
     *     rollover?: bool,
     * }  $data
     */
    public function handle(User $user, array $data): Budget
    {
        $categoryId = $data['category_id'] ?? null;

        $existing = Budget::query()
            ->where('user_id', $user->id)
            ->when(
                $categoryId === null,
                fn ($q) => $q->whereNull('category_id'),
                fn ($q) => $q->where('category_id', $categoryId),
            )
            ->first();

        if ($existing !== null) {
            $existing->update([
                'amount' => $data['amount'],
                'rollover' => $data['rollover'] ?? $existing->rollover,
            ]);

            return $existing;
        }

        return Budget::query()->create([
            'user_id' => $user->id,
            'category_id' => $categoryId,
            'amount' => $data['amount'],
            'rollover' => $data['rollover'] ?? false,
        ]);
    }
}
