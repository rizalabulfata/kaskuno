<?php

namespace App\Actions\Debts;

use App\Actions\Activity\LogActivity;
use App\Actions\Categories\SeedDefaultCategories;
use App\Actions\Transactions\CreateTransaction;
use App\Enums\CategoryType;
use App\Enums\DebtDirection;
use App\Enums\DebtStatus;
use App\Enums\TransactionType;
use App\Models\Category;
use App\Models\Debt;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

final class CreateDebt
{
    public function __construct(
        private readonly CreateTransaction $createTransaction,
        private readonly SeedDefaultCategories $seedDefaultCategories,
    ) {}

    /**
     * @param  array{
     *     direction: DebtDirection|string,
     *     counterparty: string,
     *     principal: int,
     *     started_on: string,
     *     due_on?: string|null,
     *     installment_count?: int|null,
     *     installment_amount?: int|null,
     *     note?: string|null,
     *     account_id?: int|null,
     * }  $data
     */
    public function handle(User $actor, Workspace $workspace, array $data): Debt
    {
        $direction = $data['direction'] instanceof DebtDirection
            ? $data['direction']
            : DebtDirection::from($data['direction']);

        return DB::transaction(function () use ($actor, $workspace, $data, $direction): Debt {
            $debt = Debt::query()->create([
                'workspace_id' => $workspace->id,
                'user_id' => $actor->id,
                'direction' => $direction,
                'counterparty' => $data['counterparty'],
                'principal' => $data['principal'],
                'remaining' => $data['principal'],
                'started_on' => $data['started_on'],
                'due_on' => $data['due_on'] ?? null,
                'installment_count' => $data['installment_count'] ?? null,
                'installment_amount' => $data['installment_amount'] ?? null,
                'note' => $data['note'] ?? null,
                'status' => DebtStatus::Active,
            ]);

            if (! empty($data['account_id'])) {
                $this->seedDefaultCategories->handle($workspace, $actor);

                $isPayable = $direction === DebtDirection::Payable;
                $categoryName = $isPayable ? 'Pinjaman Diterima' : 'Pinjaman Diberikan';
                $categoryType = $isPayable ? CategoryType::Income : CategoryType::Expense;

                /** @var Category $category */
                $category = Category::query()
                    ->inWorkspace($workspace)
                    ->where('type', $categoryType->value)
                    ->where('name', $categoryName)
                    ->firstOrFail();

                $this->createTransaction->handle($actor, $workspace, [
                    'type' => $isPayable ? TransactionType::Income : TransactionType::Expense,
                    'account_id' => (int) $data['account_id'],
                    'category_id' => $category->id,
                    'amount' => $data['principal'],
                    'occurred_on' => $data['started_on'],
                    'note' => ($isPayable ? 'Pinjaman dari ' : 'Pinjaman ke ').$data['counterparty'],
                    'debt_id' => $debt->id,
                ]);
            }

            app(LogActivity::class)->handle($workspace, $actor, 'debt.created', $debt, [
                'direction' => strtolower($direction->label()),
                'counterparty' => $data['counterparty'],
                'amount' => Money::format($data['principal']),
            ]);

            return $debt;
        });
    }
}
