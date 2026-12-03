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
use App\Models\Workspace;
use App\Queries\BudgetProgressQuery;
use App\Queries\WorkspaceMemberSummaryQuery;
use App\Support\FinancialPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(
        Request $request,
        BudgetProgressQuery $budgetQuery,
        WorkspaceMemberSummaryQuery $memberSummaryQuery,
    ): Response {
        /** @var User $user */
        $user = $request->user();
        $workspace = Workspace::current();
        abort_unless($workspace !== null, 403);

        $period = FinancialPeriod::forWorkspace($workspace);

        $totalBalance = (int) Account::query()
            ->inWorkspace($workspace)
            ->active()
            ->where('include_in_total', true)
            ->sum('balance');

        $periodTotals = Transaction::query()
            ->inWorkspace($workspace)
            ->where('is_scheduled', false)
            ->whereBetween('occurred_on', [$period->start->toDateString(), $period->end->toDateString()])
            ->selectRaw('
                COALESCE(SUM(CASE WHEN type = ? THEN amount ELSE 0 END), 0) as income_total,
                COALESCE(SUM(CASE WHEN type = ? THEN amount ELSE 0 END), 0) as expense_total
            ', [TransactionType::Income->value, TransactionType::Expense->value])
            ->first();

        /** @var object{income_total: int|string, expense_total: int|string}|null $periodTotals */
        $periodIncome = (int) ($periodTotals->income_total ?? 0);
        $periodExpense = (int) ($periodTotals->expense_total ?? 0);

        $recentTransactions = Transaction::query()
            ->inWorkspace($workspace)
            ->with(['account:id,name', 'toAccount:id,name', 'category:id,name', 'user:id,name'])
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
                'created_by_id' => $t->user_id,
                'created_by_name' => $t->user?->name,
            ]);

        $streakDays = $this->calculateStreak($user, $workspace);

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
            'needsOnboarding' => $user->onboarded_at === null
                && $totalBalance === 0
                && Account::query()->inWorkspace($workspace)->doesntExist(),
            'budgets' => Inertia::defer(
                fn () => $budgetQuery->forWorkspace($workspace, $period)
                    ->sortByDesc('percentage')
                    ->take(3)
                    ->values(),
            ),
            'debtsSummary' => Inertia::defer(function () use ($workspace): array {
                $active = Debt::query()
                    ->inWorkspace($workspace)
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
                    ->inWorkspace($workspace)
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
            'memberSummary' => Inertia::defer(
                function () use ($workspace, $period, $memberSummaryQuery): array {
                    $memberCount = (int) Cache::remember(
                        "workspace:{$workspace->id}:member_count",
                        now()->addMinutes(5),
                        fn (): int => $workspace->members()->count(),
                    );

                    return $memberCount > 1
                        ? $memberSummaryQuery->forWorkspace($workspace, $period)
                        : [];
                },
            ),
        ]);
    }

    private function calculateStreak(User $user, Workspace $workspace): int
    {
        $dates = Transaction::query()
            ->inWorkspace($workspace)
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

        $timezone = $workspace->timezone ?: 'Asia/Jakarta';
        $today = CarbonImmutable::now($timezone)->startOfDay();
        $latest = CarbonImmutable::parse($dates[0], $timezone)->startOfDay();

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
