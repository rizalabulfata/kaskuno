<?php

namespace App\Actions\Debts;

use App\Enums\DebtStatus;
use App\Models\Debt;
use Illuminate\Support\Carbon;

final class SettleDebt
{
    public function handle(Debt $debt): Debt
    {
        $debt->remaining = 0;
        $debt->status = DebtStatus::Paid;
        $debt->paid_at = Carbon::now();
        if ($debt->isInstallment() && $debt->installment_count !== null) {
            $debt->installment_paid_count = $debt->installment_count;
        }
        $debt->save();

        return $debt;
    }
}
