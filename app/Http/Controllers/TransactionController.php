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
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TransactionController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Transaction::class);

        $user = $request->user();
        $workspace = Workspace::current();
        abort_unless($user !== null && $workspace !== null, 403);

        $search = $request->string('q')->trim()->toString();
        $type = $request->string('type')->trim()->toString();
        $accountId = $request->integer('account_id');
        $categoryId = $request->integer('category_id');
        $createdBy = $request->integer('created_by');
        $from = $request->string('from')->trim()->toString();
        $to = $request->string('to')->trim()->toString();
        $sort = $request->string('sort')->trim()->toString();
        $dir = $request->string('dir')->trim()->toString();

        $sort = in_array($sort, ['date', 'amount'], true) ? $sort : 'date';
        $dir = in_array($dir, ['asc', 'desc'], true) ? $dir : 'desc';

        $query = Transaction::query()
            ->inWorkspace($workspace)
            ->with([
                'account:id,name,color',
                'toAccount:id,name,color',
                'category:id,name,color,type',
                'user:id,name',
                'attachments:id,attachable_type,attachable_id,thumb_path',
                'captureDraft:id,transaction_id,source,input_type',
            ])
            ->when($search !== '', fn ($q) => $q->where('note', 'like', "%{$search}%"))
            ->when($type !== '', fn ($q) => $q->where('type', $type))
            ->when($accountId > 0, fn ($q) => $q->where(fn ($sub) => $sub->where('account_id', $accountId)->orWhere('to_account_id', $accountId)))
            ->when($categoryId > 0, fn ($q) => $q->where('category_id', $categoryId))
            ->when($createdBy > 0, fn ($q) => $q->where('user_id', $createdBy))
            ->when($from !== '', fn ($q) => $q->where('occurred_on', '>=', $from))
            ->when($to !== '', fn ($q) => $q->where('occurred_on', '<=', $to));

        if ($sort === 'amount') {
            $query->orderBy('amount', $dir)->orderBy('id', $dir);
        } else {
            $query->orderBy('occurred_on', $dir)->orderBy('id', $dir);
        }

        $paginator = $query->cursorPaginate(30)->withQueryString();

        $items = collect($paginator->items())->map(function (Transaction $t): array {
            $firstAttachment = $t->attachments->first();

            return [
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
                'created_by_id' => $t->user_id,
                'created_by_name' => $t->user?->name,
                'source_label' => $t->captureDraft?->source->label(),
                'is_ocr' => $t->captureDraft?->input_type === 'image',
                'attachment' => $firstAttachment !== null ? [
                    'id' => $firstAttachment->id,
                    'url' => $firstAttachment->signedUrl(),
                    'thumb_url' => $firstAttachment->signedUrl().'&thumb=1',
                ] : null,
            ];
        })->values();

        $isCursorAppend = $request->filled('cursor');

        return Inertia::render('transactions/Index', [
            'transactions' => $isCursorAppend ? Inertia::merge($items) : $items,
            'nextCursor' => $paginator->nextCursor()?->encode(),
            'filters' => [
                'q' => $search,
                'type' => $type,
                'account_id' => $accountId > 0 ? $accountId : null,
                'category_id' => $categoryId > 0 ? $categoryId : null,
                'created_by' => $createdBy > 0 ? $createdBy : null,
                'from' => $from,
                'to' => $to,
                'sort' => $sort,
                'dir' => $dir,
            ],
            'accounts' => Inertia::once(fn () => Account::query()
                ->inWorkspace($workspace)
                ->active()
                ->orderBy('sort_order')
                ->get(['id', 'name', 'balance'])),
            'categories' => Inertia::once(fn () => Category::query()
                ->inWorkspace($workspace)
                ->where('is_system', false)
                ->active()
                ->orderBy('sort_order')
                ->get(['id', 'name', 'type', 'color'])),
            'members' => Inertia::once(function () use ($workspace, $user): array {
                $memberCount = (int) Cache::remember(
                    "workspace:{$workspace->id}:member_count",
                    now()->addMinutes(5),
                    fn (): int => WorkspaceMember::query()->where('workspace_id', $workspace->id)->count(),
                );

                if ($memberCount <= 1) {
                    return [[
                        'id' => $user->id,
                        'name' => $user->name,
                    ]];
                }

                return WorkspaceMember::query()
                    ->where('workspace_id', $workspace->id)
                    ->with('user:id,name')
                    ->orderBy('id')
                    ->get()
                    ->map(fn (WorkspaceMember $m): array => [
                        'id' => $m->user_id,
                        'name' => $m->user->name,
                    ])
                    ->values()
                    ->all();
            }),
        ]);
    }

    public function store(StoreTransactionRequest $request, CreateTransaction $action): RedirectResponse
    {
        Gate::authorize('create', Transaction::class);

        $user = $request->user();
        $workspace = Workspace::current();
        abort_unless($user !== null && $workspace !== null, 403);

        /** @var array{type: string, account_id: int, to_account_id?: int|null, category_id?: int|null, amount: int, occurred_on: string, note?: string|null, idempotency_key?: string|null} $validated */
        $validated = $request->validated();
        $action->handle($user, $workspace, $validated);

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
