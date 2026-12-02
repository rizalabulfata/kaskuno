<?php

namespace App\Queries;

use App\Enums\TransactionType;
use App\Models\Budget;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Workspace;
use App\Support\FinancialPeriod;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class BudgetProgressQuery
{
    /**
     * @return Collection<int, array{
     *     id: int,
     *     category_id: int|null,
     *     category_name: string,
     *     category_color: string,
     *     amount: int,
     *     effective_limit: int,
     *     spent: int,
     *     remaining: int,
     *     daily_allowance: int,
     *     percentage: int,
     *     status: string,
     *     rollover: bool,
     * }>
     */
    public function forWorkspace(Workspace $workspace, ?FinancialPeriod $period = null): Collection
    {
        $period ??= FinancialPeriod::forWorkspace($workspace);
        $daysRemaining = max(1, $period->daysRemaining());

        $budgets = Budget::query()
            ->inWorkspace($workspace)
            ->with('category:id,name,color')
            ->orderByRaw('CASE WHEN category_id IS NULL THEN 0 ELSE 1 END')
            ->orderBy('id')
            ->get();

        if ($budgets->isEmpty()) {
            return collect();
        }

        $spentByCategory = Transaction::query()
            ->inWorkspace($workspace)
            ->where('type', TransactionType::Expense->value)
            ->where('is_scheduled', false)
            ->whereBetween('occurred_on', [$period->start->toDateString(), $period->end->toDateString()])
            ->select('category_id', DB::raw('SUM(amount) as total_spent'))
            ->groupBy('category_id')
            ->pluck('total_spent', 'category_id');

        $totalSpent = (int) $spentByCategory->sum();

        $prevSpentByCategory = collect();
        $prevTotalSpent = 0;
        if ($budgets->contains('rollover', true)) {
            $prev = $period->previous();
            $prevSpentByCategory = Transaction::query()
                ->inWorkspace($workspace)
                ->where('type', TransactionType::Expense->value)
                ->where('is_scheduled', false)
                ->whereBetween('occurred_on', [$prev->start->toDateString(), $prev->end->toDateString()])
                ->select('category_id', DB::raw('SUM(amount) as total_spent'))
                ->groupBy('category_id')
                ->pluck('total_spent', 'category_id');
            $prevTotalSpent = (int) $prevSpentByCategory->sum();
        }

        return $budgets->map(function (Budget $budget) use ($spentByCategory, $totalSpent, $prevSpentByCategory, $prevTotalSpent, $daysRemaining): array {
            $spent = $budget->category_id === null
                ? $totalSpent
                : (int) ($spentByCategory->get($budget->category_id) ?? 0);

            $rolloverBonus = 0;
            if ($budget->rollover) {
                $prevSpent = $budget->category_id === null
                    ? $prevTotalSpent
                    : (int) ($prevSpentByCategory->get($budget->category_id) ?? 0);
                $rolloverBonus = max(0, $budget->amount - $prevSpent);
            }

            $effectiveLimit = $budget->amount + $rolloverBonus;
            $remaining = $effectiveLimit - $spent;
            $percentage = $effectiveLimit > 0 ? (int) floor(($spent * 100) / $effectiveLimit) : 100;
            $status = $percentage >= 100 ? 'over' : ($percentage >= 75 ? 'warning' : 'safe');

            return [
                'id' => $budget->id,
                'category_id' => $budget->category_id,
                'category_name' => $budget->category->name ?? 'Anggaran Total',
                'category_color' => $budget->category->color ?? '#2F7F79',
                'amount' => $budget->amount,
                'effective_limit' => $effectiveLimit,
                'spent' => $spent,
                'remaining' => $remaining,
                'daily_allowance' => $remaining > 0 ? intdiv($remaining, $daysRemaining) : 0,
                'percentage' => $percentage,
                'status' => $status,
                'rollover' => $budget->rollover,
            ];
        })->values();
    }

    /**
     * @deprecated Use forWorkspace() instead.
     *
     * @return Collection<int, array{
     *     id: int,
     *     category_id: int|null,
     *     category_name: string,
     *     category_color: string,
     *     amount: int,
     *     effective_limit: int,
     *     spent: int,
     *     remaining: int,
     *     daily_allowance: int,
     *     percentage: int,
     *     status: string,
     *     rollover: bool,
     * }>
     */
    public function forUser(User $user, ?FinancialPeriod $period = null): Collection
    {
        $workspace = $user->currentWorkspace ?? $user->personalWorkspace();
        if ($workspace === null) {
            return collect();
        }

        return $this->forWorkspace($workspace, $period);
    }
}
