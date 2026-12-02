<?php

namespace App\Policies;

use App\Enums\WorkspacePermission;
use App\Models\Account;
use App\Models\User;
use App\Models\Workspace;
use App\Policies\Concerns\ChecksWorkspace;

class AccountPolicy
{
    use ChecksWorkspace;

    public function viewAny(User $user): bool
    {
        $workspace = Workspace::current();

        return $workspace !== null && $this->allows($user, $workspace->id, WorkspacePermission::View);
    }

    public function view(User $user, Account $account): bool
    {
        return $this->allows($user, $account->workspace_id, WorkspacePermission::View);
    }

    public function create(User $user): bool
    {
        $workspace = Workspace::current();

        return $workspace !== null && $this->allows($user, $workspace->id, WorkspacePermission::ManageResources);
    }

    public function update(User $user, Account $account): bool
    {
        return $this->allows($user, $account->workspace_id, WorkspacePermission::ManageResources);
    }

    public function delete(User $user, Account $account): bool
    {
        return $this->allows($user, $account->workspace_id, WorkspacePermission::ManageResources);
    }
}
