<?php

namespace App\Policies;

use App\Enums\WorkspacePermission;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Workspace;
use App\Policies\Concerns\ChecksWorkspace;

class TransactionPolicy
{
    use ChecksWorkspace;

    public function viewAny(User $user): bool
    {
        $workspace = Workspace::current();

        return $workspace !== null && $this->allows($user, $workspace->id, WorkspacePermission::View);
    }

    public function view(User $user, Transaction $transaction): bool
    {
        return $this->allows($user, $transaction->workspace_id, WorkspacePermission::View);
    }

    public function create(User $user): bool
    {
        $workspace = Workspace::current();

        return $workspace !== null && $this->allows($user, $workspace->id, WorkspacePermission::CreateTransaction);
    }

    public function update(User $user, Transaction $transaction): bool
    {
        if ($this->allows($user, $transaction->workspace_id, WorkspacePermission::EditOthersTransaction)) {
            return true;
        }

        return $transaction->user_id === $user->id
            && $this->allows($user, $transaction->workspace_id, WorkspacePermission::EditOwnTransaction);
    }

    public function delete(User $user, Transaction $transaction): bool
    {
        if ($this->allows($user, $transaction->workspace_id, WorkspacePermission::EditOthersTransaction)) {
            return true;
        }

        return $transaction->user_id === $user->id
            && $this->allows($user, $transaction->workspace_id, WorkspacePermission::EditOwnTransaction);
    }
}
