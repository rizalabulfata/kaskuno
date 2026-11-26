<?php

namespace App\Enums;

enum SavingGoalStatus: string
{
    case Active = 'active';
    case Done = 'done';
    case Archived = 'archived';
}
