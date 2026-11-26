<?php

namespace App\Enums;

enum SavingEntryType: string
{
    case Deposit = 'deposit';
    case Withdraw = 'withdraw';
}
