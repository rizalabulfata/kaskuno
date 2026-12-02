<?php

namespace App\Http\Controllers;

use App\Enums\RecurringFrequency;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Category;
use App\Models\RecurringRule;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class RecurringController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', RecurringRule::class);

        /** @var User $user */
        $user = $request->user();
        $workspace = Workspace::current();
        abort_unless($workspace !== null, 403);

        $rules = RecurringRule::query()
            ->inWorkspace($workspace)
            ->with(['account:id,name', 'category:id,name'])
            ->orderByDesc('is_active')
            ->orderBy('next_run_on')
            ->get()
            ->map(fn (RecurringRule $r): array => [
                'id' => $r->id,
                'type' => $r->type->value,
                'type_label' => $r->type->label(),
                'amount' => $r->amount,
                'note' => $r->note,
                'frequency' => $r->frequency->value,
                'frequency_label' => $r->frequency->label(),
                'interval' => $r->interval,
                'next_run_on' => $r->next_run_on->toDateString(),
                'auto_post' => $r->auto_post,
                'is_active' => $r->is_active,
                'account_name' => $r->account->name,
                'category_name' => $r->category?->name,
            ]);

        return Inertia::render('recurring/Index', [
            'rules' => $rules,
            'accounts' => Account::query()
                ->inWorkspace($workspace)
                ->active()
                ->orderBy('sort_order')
                ->get(['id', 'name']),
            'categories' => Category::query()
                ->inWorkspace($workspace)
                ->where('is_system', false)
                ->active()
                ->orderBy('sort_order')
                ->get(['id', 'name', 'type']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', RecurringRule::class);

        /** @var User $user */
        $user = $request->user();
        $workspace = Workspace::current();
        abort_unless($workspace !== null, 403);

        /** @var array{type: string, account_id: int, category_id: int, amount: int, frequency: string, interval: int, starts_on: string, note?: string|null, auto_post?: bool} $validated */
        $validated = $request->validate([
            'type' => ['required', Rule::in([TransactionType::Income->value, TransactionType::Expense->value])],
            'account_id' => ['required', 'integer', Rule::exists('accounts', 'id')->where('workspace_id', $workspace->id)],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('workspace_id', $workspace->id)],
            'amount' => ['required', 'integer', 'min:1', 'max:'.Money::MAX_AMOUNT],
            'frequency' => ['required', Rule::enum(RecurringFrequency::class)],
            'interval' => ['required', 'integer', 'min:1', 'max:365'],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'note' => ['nullable', 'string', 'max:255'],
            'auto_post' => ['sometimes', 'boolean'],
        ]);

        RecurringRule::query()->create([
            'workspace_id' => $workspace->id,
            'user_id' => $user->id,
            'type' => $validated['type'],
            'account_id' => $validated['account_id'],
            'category_id' => $validated['category_id'],
            'amount' => $validated['amount'],
            'frequency' => $validated['frequency'],
            'interval' => $validated['interval'],
            'starts_on' => $validated['starts_on'],
            'next_run_on' => $validated['starts_on'],
            'note' => $validated['note'] ?? null,
            'auto_post' => $validated['auto_post'] ?? true,
            'is_active' => true,
        ]);

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Aturan transaksi berulang disimpan.',
        ]);
    }

    public function destroy(RecurringRule $recurring): RedirectResponse
    {
        Gate::authorize('delete', $recurring);

        $recurring->delete();

        return back()->with('toast', [
            'type' => 'info',
            'message' => 'Aturan berulang dihapus.',
        ]);
    }
}
