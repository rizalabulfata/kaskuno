<?php

namespace App\Queries;

use App\Enums\DebtDirection;
use App\Enums\DebtStatus;
use App\Enums\SavingGoalStatus;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Debt;
use App\Models\SavingGoal;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Workspace;
use App\Support\FinancialPeriod;
use Illuminate\Support\Facades\DB;

final class ReportQuery
{
    /**
     * @return array{
     *     period: array{start: string, end: string, income: int, expense: int, net: int, saving_rate: int},
     *     previous_period: array{income: int, expense: int, net: int},
     *     net_worth: array{accounts: int, savings: int, payable: int, receivable: int, total: int},
     *     expense_by_category: list<array{category_id: int|null, name: string, color: string, total: int, percentage: int}>,
     * }
     */
    public function forWorkspace(Workspace $workspace, ?FinancialPeriod $period = null): array
    {
        $period ??= FinancialPeriod::forWorkspace($workspace);
        $prev = $period->previous();

        $curStart = $period->start->toDateString();
        $curEnd = $period->end->toDateString();
        $prevStart = $prev->start->toDateString();
        $prevEnd = $prev->end->toDateString();

        $flowRow = Transaction::query()
            ->inWorkspace($workspace)
            ->where('is_scheduled', false)
            ->whereBetween('occurred_on', [$prevStart, $curEnd])
            ->whereIn('type', [TransactionType::Income->value, TransactionType::Expense->value])
            ->selectRaw('
                COALESCE(SUM(CASE WHEN occurred_on BETWEEN ? AND ? AND type = ? THEN amount ELSE 0 END), 0) as cur_income,
                COALESCE(SUM(CASE WHEN occurred_on BETWEEN ? AND ? AND type = ? THEN amount ELSE 0 END), 0) as cur_expense,
                COALESCE(SUM(CASE WHEN occurred_on BETWEEN ? AND ? AND type = ? THEN amount ELSE 0 END), 0) as prev_income,
                COALESCE(SUM(CASE WHEN occurred_on BETWEEN ? AND ? AND type = ? THEN amount ELSE 0 END), 0) as prev_expense
            ', [
                $curStart, $curEnd, TransactionType::Income->value,
                $curStart, $curEnd, TransactionType::Expense->value,
                $prevStart, $prevEnd, TransactionType::Income->value,
                $prevStart, $prevEnd, TransactionType::Expense->value,
            ])
            ->first();

        /** @var object{cur_income: int|string, cur_expense: int|string, prev_income: int|string, prev_expense: int|string}|null $flowRow */
        $income = (int) ($flowRow->cur_income ?? 0);
        $expense = (int) ($flowRow->cur_expense ?? 0);
        $net = $income - $expense;
        $savingRate = $income > 0 ? max(0, (int) round(($net * 100) / $income)) : 0;

        $prevIncome = (int) ($flowRow->prev_income ?? 0);
        $prevExpense = (int) ($flowRow->prev_expense ?? 0);

        $accountsTotal = (int) Account::query()
            ->inWorkspace($workspace)
            ->active()
            ->where('include_in_total', true)
            ->sum('balance');

        $savingsTotal = (int) SavingGoal::query()
            ->inWorkspace($workspace)
            ->where('status', '!=', SavingGoalStatus::Archived->value)
            ->sum('current_amount');

        $debtByDirection = Debt::query()
            ->inWorkspace($workspace)
            ->where('status', DebtStatus::Active->value)
            ->select('direction', DB::raw('SUM(remaining) as total'))
            ->groupBy('direction')
            ->pluck('total', 'direction');

        $payable = (int) ($debtByDirection->get(DebtDirection::Payable->value) ?? 0);
        $receivable = (int) ($debtByDirection->get(DebtDirection::Receivable->value) ?? 0);

        $byCategory = Transaction::query()
            ->where('transactions.workspace_id', $workspace->id)
            ->where('transactions.type', TransactionType::Expense->value)
            ->where('transactions.is_scheduled', false)
            ->whereBetween('transactions.occurred_on', [$period->start->toDateString(), $period->end->toDateString()])
            ->leftJoin('categories', 'categories.id', '=', 'transactions.category_id')
            ->select(
                'transactions.category_id',
                DB::raw("COALESCE(categories.name, 'Lainnya') as category_name"),
                DB::raw("COALESCE(categories.color, '#6B5A48') as category_color"),
                DB::raw('SUM(transactions.amount) as total_amount'),
            )
            ->groupBy('transactions.category_id', 'categories.name', 'categories.color')
            ->orderByDesc('total_amount')
            ->get()
            ->map(function ($row) use ($expense): array {
                /** @var object{category_id: int|null, category_name: string, category_color: string, total_amount: int|string} $row */
                $total = (int) $row->total_amount;

                return [
                    'category_id' => $row->category_id,
                    'name' => $row->category_name,
                    'color' => $row->category_color,
                    'total' => $total,
                    'percentage' => $expense > 0 ? (int) round(($total * 100) / $expense) : 0,
                ];
            })
            ->values()
            ->all();

        return [
            'period' => [
                'start' => $period->start->toDateString(),
                'end' => $period->end->toDateString(),
                'income' => $income,
                'expense' => $expense,
                'net' => $net,
                'saving_rate' => $savingRate,
            ],
            'previous_period' => [
                'income' => $prevIncome,
                'expense' => $prevExpense,
                'net' => $prevIncome - $prevExpense,
            ],
            'net_worth' => [
                'accounts' => $accountsTotal,
                'savings' => $savingsTotal,
                'payable' => $payable,
                'receivable' => $receivable,
                'total' => $accountsTotal + $savingsTotal - $payable + $receivable,
            ],
            'expense_by_category' => array_values($byCategory),
        ];
    }

    /**
     * @deprecated Use forWorkspace() instead.
     *
     * @return array{
     *     period: array{start: string, end: string, income: int, expense: int, net: int, saving_rate: int},
     *     previous_period: array{income: int, expense: int, net: int},
     *     net_worth: array{accounts: int, savings: int, payable: int, receivable: int, total: int},
     *     expense_by_category: list<array{category_id: int|null, name: string, color: string, total: int, percentage: int}>,
     * }
     */
    public function forUser(User $user, ?FinancialPeriod $period = null): array
    {
        $workspace = $user->currentWorkspace ?? $user->personalWorkspace();
        abort_if($workspace === null, 403);

        return $this->forWorkspace($workspace, $period);
    }
}
