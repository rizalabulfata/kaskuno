<?php

namespace App\Http\Controllers;

use App\Actions\Accounts\CreateAccount;
use App\Actions\Categories\SeedDefaultCategories;
use App\Enums\AccountType;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class OnboardingController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('onboarding/Index');
    }

    public function store(
        Request $request,
        CreateAccount $createAccount,
        SeedDefaultCategories $seedCategories,
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();
        $workspace = Workspace::current() ?? $user->personalWorkspace();
        abort_unless($workspace !== null, 403);

        if (! $request->boolean('skip')) {
            /** @var array{account_name: string, account_type: string, initial_balance: int} $validated */
            $validated = $request->validate([
                'account_name' => ['required', 'string', 'max:80'],
                'account_type' => ['required', Rule::enum(AccountType::class)],
                'initial_balance' => ['required', 'integer', 'min:0', 'max:'.Money::MAX_AMOUNT],
            ]);

            $createAccount->handle($user, $workspace, [
                'name' => $validated['account_name'],
                'type' => $validated['account_type'],
                'initial_balance' => $validated['initial_balance'],
            ]);
        }

        $seedCategories->handle($workspace, $user);

        $user->forceFill(['onboarded_at' => now()])->save();

        return redirect()->route('dashboard')->with('toast', [
            'type' => 'success',
            'message' => 'Selamat datang di KasKuno!',
        ]);
    }
}
