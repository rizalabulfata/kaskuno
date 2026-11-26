<?php

namespace App\Http\Controllers;

use App\Actions\Transactions\CreateTransaction;
use App\Actions\Transactions\DeleteTransaction;
use App\Actions\Transactions\UpdateTransaction;
use App\Http\Requests\Transactions\StoreTransactionRequest;
use App\Http\Requests\Transactions\UpdateTransactionRequest;
use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TransactionController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Transaction::class);

        $user = $request->user();
        abort_unless($user !== null, 403);

        $search = $request->string('q')->trim()->toString();
        $type = $request->string('type')->trim()->toString();
        $accountId = $request->integer('account_id');
        $categoryId = $request->integer('category_id');
        $from = $request->string('from')->trim()->toString();
        $to = $request->string('to')->trim()->toString();

        $query = Transaction::query()
            ->where('user_id', $user->id)
            ->with(['account:id,name,color', 'toAccount:id,name,color', 'category:id,name,color,type'])
            ->when($search !== '', fn ($q) => $q->where('note', 'like', "%{$search}%"))
            ->when($type !== '', fn ($q) => $q->where('type', $type))
            ->when($accountId > 0, fn ($q) => $q->where(fn ($sub) => $sub->where('account_id', $accountId)->orWhere('to_account_id', $accountId)))
            ->when($categoryId > 0, fn ($q) => $q->where('category_id', $categoryId))
            ->when($from !== '', fn ($q) => $q->whereDate('occurred_on', '>=', $from))
            ->when($to !== '', fn ($q) => $q->whereDate('occurred_on', '<=', $to))
            ->orderByDesc('occurred_on')
            ->orderByDesc('id');

        $paginator = $query->cursorPaginate(30)->withQueryString();

        $items = collect($paginator->items())->map(fn (Transaction $t): array => [
            'id' => $t->id,
            'type' => $t->type->value,
            'type_label' => $t->type->label(),
            'amount' => $t->amount,
            'occurred_on' => $t->occurred_on->toDateString(),
            'note' => $t->note,
            'is_scheduled' => $t->is_scheduled,
            'debt_id' => $t->debt_id,
            'account_id' => $t->account_id,
            'account_name' => $t->account->name,
            'to_account_id' => $t->to_account_id,
            'to_account_name' => $t->toAccount?->name,
            'category_id' => $t->category_id,
            'category_name' => $t->category?->name,
            'category_color' => $t->category?->color,
        ])->values();

        return Inertia::render('transactions/Index', [
            'transactions' => $items,
            'nextCursor' => $paginator->nextCursor()?->encode(),
            'filters' => [
                'q' => $search,
                'type' => $type,
                'account_id' => $accountId > 0 ? $accountId : null,
                'category_id' => $categoryId > 0 ? $categoryId : null,
                'from' => $from,
                'to' => $to,
            ],
            'accounts' => Account::query()
                ->where('user_id', $user->id)
                ->active()
                ->orderBy('sort_order')
                ->get(['id', 'name', 'balance']),
            'categories' => Category::query()
                ->where('user_id', $user->id)
                ->where('is_system', false)
                ->active()
                ->orderBy('sort_order')
                ->get(['id', 'name', 'type', 'color']),
        ]);
    }

    public function store(StoreTransactionRequest $request, CreateTransaction $action): RedirectResponse
    {
        Gate::authorize('create', Transaction::class);

        $user = $request->user();
        abort_unless($user !== null, 403);

        /** @var array{type: string, account_id: int, to_account_id?: int|null, category_id?: int|null, amount: int, occurred_on: string, note?: string|null, idempotency_key?: string|null} $validated */
        $validated = $request->validated();
        $action->handle($user, $validated);

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Transaksi berhasil dicatat.',
        ]);
    }

    public function update(UpdateTransactionRequest $request, Transaction $transaction, UpdateTransaction $action): RedirectResponse
    {
        Gate::authorize('update', $transaction);

        /** @var array{type?: string, account_id?: int, to_account_id?: int|null, category_id?: int|null, amount?: int, occurred_on?: string, note?: string|null} $validated */
        $validated = $request->validated();
        $action->handle($transaction, $validated);

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Transaksi diperbarui.',
        ]);
    }

    public function destroy(Transaction $transaction, DeleteTransaction $action): RedirectResponse
    {
        Gate::authorize('delete', $transaction);

        $action->handle($transaction);

        return back()->with('toast', [
            'type' => 'info',
            'message' => 'Transaksi dihapus.',
        ]);
    }
}
