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

        $income = $this->sumType($workspace, TransactionType::Income, $period);
        $expense = $this->sumType($workspace, TransactionType::Expense, $period);
        $net = $income - $expense;
        $savingRate = $income > 0 ? max(0, (int) round(($net * 100) / $income)) : 0;

        $prevIncome = $this->sumType($workspace, TransactionType::Income, $prev);
        $prevExpense = $this->sumType($workspace, TransactionType::Expense, $prev);

        $accountsTotal = (int) Account::query()
            ->inWorkspace($workspace)
            ->active()
            ->where('include_in_total', true)
            ->sum('balance');

        $savingsTotal = (int) SavingGoal::query()
            ->inWorkspace($workspace)
            ->where('status', '!=', SavingGoalStatus::Archived->value)
            ->sum('current_amount');

        $payable = (int) Debt::query()
            ->inWorkspace($workspace)
            ->where('status', DebtStatus::Active->value)
            ->where('direction', DebtDirection::Payable->value)
            ->sum('remaining');

        $receivable = (int) Debt::query()
            ->inWorkspace($workspace)
            ->where('status', DebtStatus::Active->value)
            ->where('direction', DebtDirection::Receivable->value)
            ->sum('remaining');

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

    private function sumType(Workspace $workspace, TransactionType $type, FinancialPeriod $period): int
    {
        return (int) Transaction::query()
            ->inWorkspace($workspace)
            ->where('type', $type->value)
            ->where('is_scheduled', false)
            ->whereBetween('occurred_on', [$period->start->toDateString(), $period->end->toDateString()])
            ->sum('amount');
    }
}
