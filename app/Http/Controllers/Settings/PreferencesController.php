<?php

namespace App\Http\Controllers\Settings;

use App\Enums\RetroEffects;
use App\Enums\ThemeId;
use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Debt;
use App\Models\SavingGoal;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Workspace;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PreferencesController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'timezone' => ['sometimes', 'string', Rule::in(DateTimeZone::listIdentifiers())],
            'period_start_day' => ['sometimes', 'integer', 'min:1', 'max:28'],
            'retro_effects' => ['sometimes', Rule::enum(RetroEffects::class)],
            'theme' => ['sometimes', Rule::enum(ThemeId::class)],
            'hide_balance' => ['sometimes', 'boolean'],
        ]);

        $user->update($validated);

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Preferensi disimpan.',
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();
        $workspace = Workspace::current();
        abort_unless($workspace !== null, 403);
        Gate::authorize('update', $workspace);

        $payload = [
            'exported_at' => now()->toIso8601String(),
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
                'timezone' => $user->timezone,
                'period_start_day' => $user->period_start_day,
            ],
            'workspace' => [
                'id' => $workspace->id,
                'name' => $workspace->name,
                'type' => $workspace->type->value,
                'timezone' => $workspace->timezone,
                'period_start_day' => $workspace->period_start_day,
            ],
            'accounts' => Account::query()->inWorkspace($workspace)->get(),
            'categories' => Category::query()->inWorkspace($workspace)->get(),
            'transactions' => Transaction::query()->inWorkspace($workspace)->get(),
            'budgets' => Budget::query()->inWorkspace($workspace)->get(),
            'debts' => Debt::query()->inWorkspace($workspace)->get(),
            'saving_goals' => SavingGoal::query()->inWorkspace($workspace)->with('entries')->get(),
        ];

        $filename = 'kaskuno-export-'.now()->format('Y-m-d').'.json';

        return response()->streamDownload(function () use ($payload): void {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }, $filename, ['Content-Type' => 'application/json']);
    }
}
