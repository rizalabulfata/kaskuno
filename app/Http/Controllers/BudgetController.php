<?php

namespace App\Http\Controllers;

use App\Actions\Budgets\UpsertBudget;
use App\Enums\CategoryType;
use App\Http\Requests\Budgets\StoreBudgetRequest;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Workspace;
use App\Queries\BudgetProgressQuery;
use App\Support\FinancialPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BudgetController extends Controller
{
    public function index(Request $request, BudgetProgressQuery $query): Response
    {
        Gate::authorize('viewAny', Budget::class);

        $user = $request->user();
        $workspace = Workspace::current();
        abort_unless($user !== null && $workspace !== null, 403);

        $period = FinancialPeriod::forWorkspace($workspace);

        return Inertia::render('budgets/Index', [
            'budgets' => $query->forWorkspace($workspace, $period)->values(),
            'period' => [
                'start' => $period->start->toDateString(),
                'end' => $period->end->toDateString(),
                'days_remaining' => $period->daysRemaining(),
            ],
            'expenseCategories' => Category::query()
                ->inWorkspace($workspace)
                ->where('type', CategoryType::Expense->value)
                ->where('is_system', false)
                ->active()
                ->orderBy('sort_order')
                ->get(['id', 'name', 'color']),
        ]);
    }

    public function store(StoreBudgetRequest $request, UpsertBudget $action): RedirectResponse
    {
        Gate::authorize('create', Budget::class);

        $user = $request->user();
        $workspace = Workspace::current();
        abort_unless($user !== null && $workspace !== null, 403);

        /** @var array{category_id?: int|null, amount: int, rollover?: bool} $validated */
        $validated = $request->validated();
        $action->handle($user, $workspace, $validated);

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Anggaran disimpan.',
        ]);
    }

    public function destroy(Budget $budget): RedirectResponse
    {
        Gate::authorize('delete', $budget);

        $budget->delete();

        return back()->with('toast', [
            'type' => 'info',
            'message' => 'Anggaran dihapus.',
        ]);
    }
}
