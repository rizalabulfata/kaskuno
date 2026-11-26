<?php

namespace App\Actions\Debts;

use App\Actions\Categories\SeedDefaultCategories;
use App\Actions\Transactions\CreateTransaction;
use App\Enums\CategoryType;
use App\Enums\DebtDirection;
use App\Enums\DebtStatus;
use App\Enums\TransactionType;
use App\Models\Category;
use App\Models\Debt;
use App\Models\User;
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

            $this->seedDefaultCategories->handle($user);

            $isPayable = $locked->direction === DebtDirection::Payable;
            $categoryName = $isPayable ? 'Bayar Hutang' : 'Terima Piutang';
            $categoryType = $isPayable ? CategoryType::Expense : CategoryType::Income;

            /** @var Category $category */
            $category = Category::query()
                ->where('user_id', $user->id)
                ->where('type', $categoryType->value)
                ->where('name', $categoryName)
                ->firstOrFail();

            $this->createTransaction->handle($user, [
                'type' => $isPayable ? TransactionType::Expense : TransactionType::Income,
                'account_id' => $data['account_id'],
                'category_id' => $category->id,
                'amount' => $data['amount'],
                'occurred_on' => $data['occurred_on'],
                'note' => $data['note'] ?? ($isPayable ? 'Bayar hutang ke ' : 'Terima piutang dari ').$locked->counterparty,
                'debt_id' => $locked->id,
            ]);

            $locked->remaining -= $data['amount'];
            if ($locked->remaining === 0) {
                $locked->status = DebtStatus::Paid;
                $locked->paid_at = Carbon::now();
            }
            $locked->save();

            return $locked;
        });
    }
}
