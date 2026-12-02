<?php

namespace App\Actions\Debts;

use App\Actions\Activity\LogActivity;
use App\Actions\Categories\SeedDefaultCategories;
use App\Actions\Transactions\CreateTransaction;
use App\Enums\CategoryType;
use App\Enums\DebtDirection;
use App\Enums\DebtKind;
use App\Enums\DebtStatus;
use App\Enums\TransactionType;
use App\Models\Category;
use App\Models\Debt;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Money;
use Carbon\CarbonImmutable;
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
     *     kind?: DebtKind|string|null,
     *     counterparty: string,
     *     principal: int,
     *     interest_amount?: int|null,
     *     started_on: string,
     *     due_on?: string|null,
     *     installment_count?: int|null,
     *     installment_amount?: int|null,
     *     installment_day?: int|null,
     *     note?: string|null,
     *     account_id?: int|null,
     * }  $data
     */
    public function handle(User $actor, Workspace $workspace, array $data): Debt
    {
        $direction = $data['direction'] instanceof DebtDirection
            ? $data['direction']
            : DebtDirection::from($data['direction']);

        $rawKind = $data['kind'] ?? null;
        $kind = match (true) {
            $rawKind instanceof DebtKind => $rawKind,
            is_string($rawKind) && $rawKind !== '' => DebtKind::from($rawKind),
            default => DebtKind::Personal,
        };

        $principal = $data['principal'];
        $installmentCount = isset($data['installment_count']) && $data['installment_count'] > 0
            ? $data['installment_count']
            : null;
        $installmentAmount = isset($data['installment_amount']) && $data['installment_amount'] > 0
            ? $data['installment_amount']
            : null;
        $installmentDay = isset($data['installment_day']) && $data['installment_day'] > 0
            ? $data['installment_day']
            : null;
        $interestAmount = isset($data['interest_amount']) ? max(0, $data['interest_amount']) : null;

        if ($installmentCount !== null) {
            if ($installmentAmount !== null && $interestAmount === null) {
                $totalFromInstallments = $installmentCount * $installmentAmount;
                $interestAmount = $totalFromInstallments > $principal
                    ? $totalFromInstallments - $principal
                    : 0;
            }
            $interestAmount ??= 0;
            if ($installmentAmount === null) {
                $installmentAmount = intdiv($principal + $interestAmount + $installmentCount - 1, $installmentCount);
            }
        } else {
            $interestAmount ??= 0;
        }

        $dueOn = $data['due_on'] ?? null;
        if (($dueOn === null || $dueOn === '') && $installmentCount !== null && $installmentDay !== null) {
            $nextMonth = CarbonImmutable::parse($data['started_on'])->addMonthNoOverflow();
            $dueOn = $nextMonth->setDay(min($installmentDay, $nextMonth->daysInMonth))->toDateString();
        }

        $remaining = $principal + $interestAmount;

        return DB::transaction(function () use ($actor, $workspace, $data, $direction, $kind, $principal, $interestAmount, $remaining, $dueOn, $installmentCount, $installmentAmount, $installmentDay): Debt {
            $debt = Debt::query()->create([
                'workspace_id' => $workspace->id,
                'user_id' => $actor->id,
                'direction' => $direction,
                'kind' => $kind,
                'counterparty' => $data['counterparty'],
                'principal' => $principal,
                'interest_amount' => $interestAmount,
                'remaining' => $remaining,
                'started_on' => $data['started_on'],
                'due_on' => $dueOn,
                'installment_count' => $installmentCount,
                'installment_paid_count' => 0,
                'installment_amount' => $installmentAmount,
                'installment_day' => $installmentDay,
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
