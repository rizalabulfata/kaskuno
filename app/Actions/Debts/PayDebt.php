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
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class PayDebt
{
    public function __construct(
        private readonly CreateTransaction $createTransaction,
        private readonly SeedDefaultCategories $seedDefaultCategories,
    ) {}

    /**
     * @param  array{
     *     account_id: int,
     *     amount: int,
     *     occurred_on: string,
     *     note?: string|null,
     * }  $data
     *
     * @throws ValidationException
     */
    public function handle(User $user, Debt $debt, array $data): Debt
    {
        return DB::transaction(function () use ($user, $debt, $data): Debt {
            /** @var Debt $locked */
            $locked = Debt::query()->whereKey($debt->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === DebtStatus::Paid || $locked->remaining <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Hutang/piutang ini sudah lunas.',
                ]);
            }

            if ($data['amount'] > $locked->remaining) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal pembayaran melebihi sisa hutang/piutang.',
                ]);
            }

            /** @var Workspace $workspace */
            $workspace = $locked->workspace;
            $this->seedDefaultCategories->handle($workspace, $user);

            $isPayable = $locked->direction === DebtDirection::Payable;
            $categoryName = $isPayable ? 'Bayar Hutang' : 'Terima Piutang';
            $categoryType = $isPayable ? CategoryType::Expense : CategoryType::Income;

            /** @var Category $category */
            $category = Category::query()
                ->inWorkspace($workspace)
                ->where('type', $categoryType->value)
                ->where('name', $categoryName)
                ->firstOrFail();

            $defaultNote = $isPayable ? 'Bayar hutang ke '.$locked->counterparty : 'Terima piutang dari '.$locked->counterparty;
            if ($locked->isInstallment() && $locked->installment_count !== null) {
                $nextNumber = min($locked->installment_count, $locked->installment_paid_count + 1);
                $defaultNote = "Cicilan ke-{$nextNumber}/{$locked->installment_count} {$locked->counterparty}";
            }

            $this->createTransaction->handle($user, $workspace, [
                'type' => $isPayable ? TransactionType::Expense : TransactionType::Income,
                'account_id' => $data['account_id'],
                'category_id' => $category->id,
                'amount' => $data['amount'],
                'occurred_on' => $data['occurred_on'],
                'note' => $data['note'] ?? $defaultNote,
                'debt_id' => $locked->id,
            ]);

            $locked->remaining -= $data['amount'];
            if ($locked->remaining === 0) {
                $locked->status = DebtStatus::Paid;
                $locked->paid_at = Carbon::now();
                if ($locked->isInstallment() && $locked->installment_count !== null) {
                    $locked->installment_paid_count = $locked->installment_count;
                }
            } elseif ($locked->isInstallment() && $locked->installment_count !== null) {
                $locked->installment_paid_count = min(
                    $locked->installment_count,
                    $locked->installment_paid_count + 1,
                );
                if ($locked->due_on !== null) {
                    $nextDue = CarbonImmutable::instance($locked->due_on)->addMonthNoOverflow();
                    if ($locked->installment_day !== null) {
                        $nextDue = $nextDue->setDay(min($locked->installment_day, $nextDue->daysInMonth));
                    }
                    $locked->due_on = Carbon::instance($nextDue->toMutable());
                }
            }
            $locked->save();

            app(LogActivity::class)->handle($workspace, $user, 'debt.paid', $locked, [
                'counterparty' => $locked->counterparty,
                'amount' => Money::format($data['amount']),
            ]);

            return $locked;
        });
    }
}
