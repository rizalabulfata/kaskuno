<?php

namespace App\Enums;

enum DebtDirection: string
{
    case Payable = 'payable';
    case Receivable = 'receivable';

    public function label(): string
    {
        return match ($this) {
            self::Payable => 'Hutang Saya',
            self::Receivable => 'Piutang',
        };
    }
}
