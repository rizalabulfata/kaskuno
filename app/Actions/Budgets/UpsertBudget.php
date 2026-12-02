<?php

namespace App\Actions\Budgets;

use App\Actions\Activity\LogActivity;
use App\Models\Budget;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Money;

final class UpsertBudget
{
    /**
     * @param  array{
     *     category_id?: int|null,
     *     amount: int,
     *     rollover?: bool,
     * }  $data
     */
    public function handle(User $actor, Workspace $workspace, array $data): Budget
    {
        $categoryId = $data['category_id'] ?? null;

        $existing = Budget::query()
            ->inWorkspace($workspace)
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

            app(LogActivity::class)->handle($workspace, $actor, 'budget.upserted', $existing, [
                'category' => $existing->category->name ?? 'Anggaran Total',
                'amount' => Money::format($data['amount']),
            ]);

            return $existing;
        }

        $budget = Budget::query()->create([
            'workspace_id' => $workspace->id,
            'user_id' => $actor->id,
            'category_id' => $categoryId,
            'amount' => $data['amount'],
            'rollover' => $data['rollover'] ?? false,
        ]);

        app(LogActivity::class)->handle($workspace, $actor, 'budget.upserted', $budget, [
            'category' => $budget->category->name ?? 'Anggaran Total',
            'amount' => Money::format($data['amount']),
        ]);

        return $budget;
    }
}
