<?php

namespace App\Queries;

use App\Enums\TransactionType;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Workspace;
use App\Support\FinancialPeriod;
use Illuminate\Support\Facades\DB;

final class WorkspaceMemberSummaryQuery
{
    /**
     * @return list<array{
     *     user_id: int|null,
     *     name: string,
     *     income: int,
     *     expense: int,
     *     count: int,
     * }>
     */
    public function forWorkspace(Workspace $workspace, ?FinancialPeriod $period = null): array
    {
        $period ??= FinancialPeriod::forWorkspace($workspace);

        $rows = Transaction::query()
            ->inWorkspace($workspace)
            ->where('is_scheduled', false)
            ->whereIn('type', [TransactionType::Income->value, TransactionType::Expense->value])
            ->whereBetween('occurred_on', [$period->start->toDateString(), $period->end->toDateString()])
            ->select(
                'user_id',
                DB::raw("SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as total_income"),
                DB::raw("SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as total_expense"),
                DB::raw('COUNT(*) as tx_count'),
            )
            ->groupBy('user_id')
            ->get();

        if ($rows->isEmpty()) {
            return [];
        }

        $userIds = $rows->pluck('user_id')->filter()->unique()->values()->all();
        $users = $userIds !== []
            ? User::query()->whereIn('id', $userIds)->pluck('name', 'id')
            : collect();

        $former = __('workspace.former_member');
        $formerLabel = is_string($former) ? $former : 'Mantan anggota';

        $mapped = $rows->map(function ($row) use ($users, $formerLabel): array {
            /** @var object{user_id: int|null, total_income: int|string, total_expense: int|string, tx_count: int|string} $row */
            $userId = $row->user_id !== null ? (int) $row->user_id : null;
            $name = $userId !== null
                ? (string) ($users->get($userId) ?? $formerLabel)
                : $formerLabel;

            return [
                'user_id' => $userId,
                'name' => $name,
                'income' => (int) $row->total_income,
                'expense' => (int) $row->total_expense,
                'count' => (int) $row->tx_count,
            ];
        })->sortByDesc('expense')->all();

        return array_values($mapped);
    }
}
