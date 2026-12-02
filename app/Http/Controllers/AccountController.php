<?php

namespace App\Http\Controllers;

use App\Actions\Accounts\ArchiveAccount;
use App\Actions\Accounts\CreateAccount;
use App\Actions\Accounts\DeleteAccount;
use App\Actions\Accounts\UpdateAccount;
use App\Enums\AccountType;
use App\Http\Requests\Accounts\StoreAccountRequest;
use App\Http\Requests\Accounts\UpdateAccountRequest;
use App\Models\Account;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Account::class);

        $user = $request->user();
        $workspace = Workspace::current();
        abort_unless($user !== null && $workspace !== null, 403);

        $accounts = Account::query()
            ->inWorkspace($workspace)
            ->orderByRaw('CASE WHEN archived_at IS NULL THEN 0 ELSE 1 END')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (Account $account): array => [
                'id' => $account->id,
                'name' => $account->name,
                'type' => $account->type->value,
                'type_label' => $account->type->label(),
                'icon' => $account->icon,
                'color' => $account->color,
                'initial_balance' => $account->initial_balance,
                'balance' => $account->balance,
                'include_in_total' => $account->include_in_total,
                'sort_order' => $account->sort_order,
                'archived_at' => $account->archived_at?->toIso8601String(),
            ]);

        return Inertia::render('accounts/Index', [
            'accounts' => $accounts,
            'accountTypes' => array_map(
                fn (AccountType $type): array => [
                    'value' => $type->value,
                    'label' => $type->label(),
                ],
                AccountType::cases(),
            ),
        ]);
    }

    public function store(StoreAccountRequest $request, CreateAccount $action): RedirectResponse
    {
        Gate::authorize('create', Account::class);

        $user = $request->user();
        $workspace = Workspace::current();
        abort_unless($user !== null && $workspace !== null, 403);

        /** @var array{name: string, type: string, icon?: string, color?: string, initial_balance?: int, include_in_total?: bool, sort_order?: int} $validated */
        $validated = $request->validated();
        $action->handle($user, $workspace, $validated);

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Akun berhasil ditambahkan.',
        ]);
    }

    public function update(UpdateAccountRequest $request, Account $account, UpdateAccount $action): RedirectResponse
    {
        Gate::authorize('update', $account);

        /** @var array{name?: string, type?: string, icon?: string, color?: string, initial_balance?: int, include_in_total?: bool, sort_order?: int} $validated */
        $validated = $request->validated();
        $action->handle($account, $validated);

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Akun berhasil diperbarui.',
        ]);
    }

    public function archive(Request $request, Account $account, ArchiveAccount $action): RedirectResponse
    {
        Gate::authorize('update', $account);

        $restore = $request->boolean('restore');
        $action->handle($account, ! $restore);

        return back()->with('toast', [
            'type' => 'info',
            'message' => $restore ? 'Akun diaktifkan kembali.' : 'Akun diarsipkan.',
        ]);
    }

    public function destroy(Account $account, DeleteAccount $action): RedirectResponse
    {
        Gate::authorize('delete', $account);

        $action->handle($account);

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Akun dihapus.',
        ]);
    }
}
