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
        $debt->save();

        return $debt;
    }
}
