<?php

namespace App\Enums;

enum DebtKind: string
{
    case Personal = 'personal';
    case Paylater = 'paylater';
    case CreditCard = 'credit_card';
    case Installment = 'installment';
    case Loan = 'loan';
    case Mortgage = 'mortgage';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Personal => 'Pinjaman Pribadi',
            self::Paylater => 'PayLater',
            self::CreditCard => 'Kartu Kredit',
            self::Installment => 'Kredit / Cicilan',
            self::Loan => 'Pinjaman / KTA',
            self::Mortgage => 'KPR / KKB',
            self::Other => 'Lainnya',
        };
    }

    public function isInstallmentDefault(): bool
    {
        return in_array($this, [
            self::Paylater,
            self::CreditCard,
            self::Installment,
            self::Mortgage,
        ], true);
    }
}
