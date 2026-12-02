<?php

namespace App\Http\Controllers;

use App\Actions\Savings\CreateSavingGoal;
use App\Actions\Savings\RecordSavingEntry;
use App\Http\Requests\Savings\StoreSavingEntryRequest;
use App\Http\Requests\Savings\StoreSavingGoalRequest;
use App\Models\Account;
use App\Models\SavingGoal;
use App\Models\Workspace;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SavingGoalController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', SavingGoal::class);

        $user = $request->user();
        $workspace = Workspace::current();
        abort_unless($user !== null && $workspace !== null, 403);

        $today = CarbonImmutable::now($workspace->timezone ?: 'Asia/Jakarta')->startOfDay();

        $goals = SavingGoal::query()
            ->inWorkspace($workspace)
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 WHEN status = 'done' THEN 1 ELSE 2 END")
            ->orderBy('id')
            ->get()
            ->map(function (SavingGoal $goal) use ($today): array {
                $percentage = $goal->target_amount > 0
                    ? min(100, (int) floor(($goal->current_amount * 100) / $goal->target_amount))
                    : 100;

                $remaining = max(0, $goal->target_amount - $goal->current_amount);
                $monthlySuggestion = null;
                if ($goal->target_date !== null && $remaining > 0) {
                    $months = max(1, (int) ceil($today->diffInDays($goal->target_date->startOfDay(), false) / 30));
                    $monthlySuggestion = (int) ceil($remaining / $months);
                }

                return [
                    'id' => $goal->id,
                    'name' => $goal->name,
                    'target_amount' => $goal->target_amount,
                    'current_amount' => $goal->current_amount,
                    'target_date' => $goal->target_date?->toDateString(),
                    'status' => $goal->status->value,
                    'percentage' => $percentage,
                    'monthly_suggestion' => $monthlySuggestion,
                ];
            });

        return Inertia::render('savings/Index', [
            'goals' => $goals,
            'accounts' => Account::query()
                ->inWorkspace($workspace)
                ->active()
                ->orderBy('sort_order')
                ->get(['id', 'name', 'balance']),
        ]);
    }

    public function store(StoreSavingGoalRequest $request, CreateSavingGoal $action): RedirectResponse
    {
        Gate::authorize('create', SavingGoal::class);

        $user = $request->user();
        $workspace = Workspace::current();
        abort_unless($user !== null && $workspace !== null, 403);

        /** @var array{name: string, target_amount: int, target_date?: string|null, icon?: string, color?: string} $validated */
        $validated = $request->validated();
        $action->handle($user, $workspace, $validated);

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Target tabungan dibuat.',
        ]);
    }

    public function storeEntry(StoreSavingEntryRequest $request, SavingGoal $saving, RecordSavingEntry $action): RedirectResponse
    {
        Gate::authorize('recordEntry', $saving);

        /** @var array{type: string, amount: int, occurred_on: string, account_id?: int|null, note?: string|null} $validated */
        $validated = $request->validated();
        $action->handle($saving, $validated);

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Entri tabungan disimpan.',
        ]);
    }

    public function destroy(SavingGoal $saving): RedirectResponse
    {
        Gate::authorize('delete', $saving);

        $saving->delete();

        return back()->with('toast', [
            'type' => 'info',
            'message' => 'Target tabungan dihapus.',
        ]);
    }
}
