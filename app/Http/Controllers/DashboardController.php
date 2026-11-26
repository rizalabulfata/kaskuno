<?php

namespace App\Http\Controllers;

use App\Enums\DebtDirection;
use App\Enums\DebtStatus;
use App\Enums\SavingGoalStatus;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Debt;
use App\Models\SavingGoal;
use App\Models\Transaction;
use App\Models\User;
use App\Queries\BudgetProgressQuery;
use App\Support\FinancialPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, BudgetProgressQuery $budgetQuery): Response
    {
        /** @var User $user */
        $user = $request->user();
        $period = FinancialPeriod::forUser($user);

        $totalBalance = (int) Account::query()
            ->where('user_id', $user->id)
            ->active()
            ->where('include_in_total', true)
            ->sum('balance');

        $periodIncome = (int) Transaction::query()
            ->where('user_id', $user->id)
            ->where('type', TransactionType::Income->value)
            ->where('is_scheduled', false)
            ->whereBetween('occurred_on', [$period->start->toDateString(), $period->end->toDateString()])
            ->sum('amount');

        $periodExpense = (int) Transaction::query()
            ->where('user_id', $user->id)
            ->where('type', TransactionType::Expense->value)
            ->where('is_scheduled', false)
            ->whereBetween('occurred_on', [$period->start->toDateString(), $period->end->toDateString()])
            ->sum('amount');

        $recentTransactions = Transaction::query()
            ->where('user_id', $user->id)
            ->with(['account:id,name', 'toAccount:id,name', 'category:id,name'])
            ->orderByDesc('occurred_on')
            ->orderByDesc('id')
            ->limit(6)
            ->get()
            ->map(fn (Transaction $t): array => [
                'id' => $t->id,
                'type' => $t->type->value,
                'amount' => $t->amount,
                'occurred_on' => $t->occurred_on->toDateString(),
                'note' => $t->note,
                'account_name' => $t->account->name,
                'to_account_name' => $t->toAccount?->name,
                'category_name' => $t->category->name ?? $t->type->label(),
            ]);

        $streakDays = $this->calculateStreak($user);

        return Inertia::render('Dashboard', [
            'totalBalance' => $totalBalance,
            'periodSummary' => [
                'start' => $period->start->toDateString(),
                'end' => $period->end->toDateString(),
                'income' => $periodIncome,
                'expense' => $periodExpense,
                'net' => $periodIncome - $periodExpense,
            ],
            'recentTransactions' => $recentTransactions,
            'streakDays' => $streakDays,
            'needsOnboarding' => $user->onboarded_at === null && Account::query()->where('user_id', $user->id)->doesntExist(),
            'budgets' => Inertia::defer(
                fn () => $budgetQuery->forUser($user, $period)
                    ->sortByDesc('percentage')
                    ->take(3)
                    ->values(),
            ),
            'debtsSummary' => Inertia::defer(function () use ($user): array {
                $active = Debt::query()
                    ->where('user_id', $user->id)
                    ->where('status', DebtStatus::Active->value)
                    ->get(['direction', 'remaining', 'due_on']);

                return [
                    'payable' => (int) $active->where('direction', DebtDirection::Payable)->sum('remaining'),
                    'receivable' => (int) $active->where('direction', DebtDirection::Receivable)->sum('remaining'),
                    'count' => $active->count(),
                ];
            }),
            'topSavings' => Inertia::defer(
                fn () => SavingGoal::query()
                    ->where('user_id', $user->id)
                    ->where('status', SavingGoalStatus::Active->value)
                    ->orderBy('id')
                    ->limit(2)
                    ->get(['id', 'name', 'target_amount', 'current_amount'])
                    ->map(fn (SavingGoal $g): array => [
                        'id' => $g->id,
                        'name' => $g->name,
                        'target_amount' => $g->target_amount,
                        'current_amount' => $g->current_amount,
                        'percentage' => $g->target_amount > 0
                            ? min(100, (int) floor(($g->current_amount * 100) / $g->target_amount))
                            : 100,
                    ]),
            ),
        ]);
    }

    private function calculateStreak(User $user): int
    {
        $dates = Transaction::query()
            ->where('user_id', $user->id)
            ->select('occurred_on')
            ->distinct()
            ->orderByDesc('occurred_on')
            ->limit(60)
            ->pluck('occurred_on')
            ->map(fn ($d): string => CarbonImmutable::parse($d)->toDateString())
            ->all();

        if ($dates === []) {
            return 0;
        }

        $today = CarbonImmutable::now($user->timezone)->startOfDay();
        $latest = CarbonImmutable::parse($dates[0], $user->timezone)->startOfDay();

        if ($latest->diffInDays($today) > 1) {
            return 0;
        }

        $streak = 0;
        $cursor = $latest;
        $dateSet = array_flip($dates);

        while (isset($dateSet[$cursor->toDateString()])) {
            $streak++;
            $cursor = $cursor->subDay();
        }

        return $streak;
    }
}
