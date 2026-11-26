<?php

namespace App\Policies;

use App\Models\RecurringRule;
use App\Models\User;

class RecurringRulePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, RecurringRule $rule): bool
    {
        return $rule->user_id === $user->id;
    }

    public function delete(User $user, RecurringRule $rule): bool
    {
        return $rule->user_id === $user->id;
    }
}
