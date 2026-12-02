<?php

namespace App\Http\Controllers;

use App\Actions\Debts\CreateDebt;
use App\Actions\Debts\PayDebt;
use App\Actions\Debts\SettleDebt;
use App\Enums\DebtDirection;
use App\Enums\DebtKind;
use App\Enums\DebtStatus;
use App\Http\Requests\Debts\PayDebtRequest;
use App\Http\Requests\Debts\StoreDebtRequest;
use App\Models\Account;
use App\Models\Debt;
use App\Models\Transaction;
use App\Models\Workspace;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DebtController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Debt::class);

        $user = $request->user();
        $workspace = Workspace::current();
        abort_unless($user !== null && $workspace !== null, 403);

        $today = CarbonImmutable::now($workspace->timezone ?: 'Asia/Jakarta')->startOfDay();

        $debts = Debt::query()
            ->inWorkspace($workspace)
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->orderByRaw('CASE WHEN due_on IS NULL THEN 1 ELSE 0 END')
            ->orderBy('due_on')
            ->orderByDesc('id')
            ->get()
            ->map(function (Debt $debt) use ($today): array {
                $daysDiff = $debt->due_on !== null
                    ? (int) $today->diffInDays($debt->due_on->startOfDay(), false)
                    : null;

                return [
                    'id' => $debt->id,
                    'direction' => $debt->direction->value,
                    'direction_label' => $debt->direction->label(),
                    'kind' => $debt->kind->value,
                    'kind_label' => $debt->kind->label(),
                    'counterparty' => $debt->counterparty,
                    'principal' => $debt->principal,
                    'interest_amount' => $debt->interest_amount,
                    'total_obligation' => $debt->totalObligation(),
                    'remaining' => $debt->remaining,
                    'started_on' => $debt->started_on->toDateString(),
                    'due_on' => $debt->due_on?->toDateString(),
                    'due_days_diff' => $daysDiff,
                    'installment_count' => $debt->installment_count,
                    'installment_paid_count' => $debt->installment_paid_count,
                    'installment_amount' => $debt->installment_amount,
                    'installment_day' => $debt->installment_day,
                    'is_installment' => $debt->isInstallment(),
                    'status' => $debt->status->value,
                    'status_label' => $debt->status->label(),
                    'note' => $debt->note,
                ];
            });

        $totalPayable = $debts
            ->where('direction', DebtDirection::Payable->value)
            ->where('status', DebtStatus::Active->value)
            ->sum('remaining');

        $totalReceivable = $debts
            ->where('direction', DebtDirection::Receivable->value)
            ->where('status', DebtStatus::Active->value)
            ->sum('remaining');

        $monthlyInstallment = $debts
            ->where('direction', DebtDirection::Payable->value)
            ->where('status', DebtStatus::Active->value)
            ->where('is_installment', true)
            ->sum(fn (array $d): int => (int) ($d['installment_amount'] ?? 0));

        return Inertia::render('debts/Index', [
            'debts' => $debts->values(),
            'summary' => [
                'payable' => (int) $totalPayable,
                'receivable' => (int) $totalReceivable,
                'monthly_installment' => (int) $monthlyInstallment,
            ],
            'kinds' => array_map(fn (DebtKind $kind): array => [
                'value' => $kind->value,
                'label' => $kind->label(),
                'installment_default' => $kind->isInstallmentDefault(),
            ], DebtKind::cases()),
            'accounts' => Account::query()
                ->inWorkspace($workspace)
                ->active()
                ->orderBy('sort_order')
                ->get(['id', 'name']),
        ]);
    }

    public function show(Request $request, Debt $debt): Response
    {
        Gate::authorize('view', $debt);

        $user = $request->user();
        abort_unless($user !== null, 403);

        $payments = $debt->payments()
            ->with('account:id,name')
            ->orderByDesc('occurred_on')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Transaction $t): array => [
                'id' => $t->id,
                'amount' => $t->amount,
                'occurred_on' => $t->occurred_on->toDateString(),
                'account_name' => $t->account->name,
                'note' => $t->note,
            ]);

        $upcomingSchedule = [];
        if ($debt->isInstallment() && $debt->status === DebtStatus::Active && $debt->installment_count !== null) {
            $remainingAmount = $debt->remaining;
            $baseInstallment = $debt->installment_amount ?? $remainingAmount;
            $startNumber = $debt->installment_paid_count + 1;
            $cursorDate = $debt->due_on !== null
                ? CarbonImmutable::instance($debt->due_on)
                : CarbonImmutable::instance($debt->started_on)->addMonthNoOverflow();

            for ($num = $startNumber; $num <= $debt->installment_count && $remainingAmount > 0; $num++) {
                $amount = $num === $debt->installment_count
                    ? $remainingAmount
                    : min($baseInstallment, $remainingAmount);

                if ($debt->installment_day !== null) {
                    $cursorDate = $cursorDate->setDay(min($debt->installment_day, $cursorDate->daysInMonth));
                }

                $upcomingSchedule[] = [
                    'number' => $num,
                    'due_on' => $cursorDate->toDateString(),
                    'amount' => $amount,
                ];

                $remainingAmount -= $amount;
                $cursorDate = $cursorDate->addMonthNoOverflow();
            }
        }

        return Inertia::render('debts/Show', [
            'debt' => [
                'id' => $debt->id,
                'direction' => $debt->direction->value,
                'direction_label' => $debt->direction->label(),
                'kind' => $debt->kind->value,
                'kind_label' => $debt->kind->label(),
                'counterparty' => $debt->counterparty,
                'principal' => $debt->principal,
                'interest_amount' => $debt->interest_amount,
                'total_obligation' => $debt->totalObligation(),
                'remaining' => $debt->remaining,
                'started_on' => $debt->started_on->toDateString(),
                'due_on' => $debt->due_on?->toDateString(),
                'installment_count' => $debt->installment_count,
                'installment_paid_count' => $debt->installment_paid_count,
                'installment_amount' => $debt->installment_amount,
                'installment_day' => $debt->installment_day,
                'is_installment' => $debt->isInstallment(),
                'status' => $debt->status->value,
                'status_label' => $debt->status->label(),
                'note' => $debt->note,
            ],
            'upcoming_schedule' => $upcomingSchedule,
            'payments' => $payments,
            'accounts' => Account::query()
                ->inWorkspace($debt->workspace_id)
                ->active()
                ->orderBy('sort_order')
                ->get(['id', 'name']),
        ]);
    }

    public function store(StoreDebtRequest $request, CreateDebt $action): RedirectResponse
    {
        Gate::authorize('create', Debt::class);

        $user = $request->user();
        $workspace = Workspace::current();
        abort_unless($user !== null && $workspace !== null, 403);

        /** @var array{direction: string, kind?: string|null, counterparty: string, principal: int, interest_amount?: int|null, started_on: string, due_on?: string|null, installment_count?: int|null, installment_amount?: int|null, installment_day?: int|null, note?: string|null, account_id?: int|null} $validated */
        $validated = $request->validated();
        $action->handle($user, $workspace, $validated);

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Catatan hutang/piutang disimpan.',
        ]);
    }

    public function pay(PayDebtRequest $request, Debt $debt, PayDebt $action): RedirectResponse
    {
        Gate::authorize('pay', $debt);

        $user = $request->user();
        abort_unless($user !== null, 403);

        /** @var array{account_id: int, amount: int, occurred_on: string, note?: string|null} $validated */
        $validated = $request->validated();
        $action->handle($user, $debt, $validated);

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Pembayaran tercatat.',
        ]);
    }

    public function settle(Debt $debt, SettleDebt $action): RedirectResponse
    {
        Gate::authorize('update', $debt);

        $action->handle($debt);

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Ditandai lunas.',
        ]);
    }
}
