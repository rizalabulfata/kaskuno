<?php

namespace App\Policies;

use App\Enums\WorkspacePermission;
use App\Models\Debt;
use App\Models\User;
use App\Models\Workspace;
use App\Policies\Concerns\ChecksWorkspace;

class DebtPolicy
{
    use ChecksWorkspace;

    public function viewAny(User $user): bool
    {
        $workspace = Workspace::current();

        return $workspace !== null && $this->allows($user, $workspace->id, WorkspacePermission::View);
    }

    public function view(User $user, Debt $debt): bool
    {
        return $this->allows($user, $debt->workspace_id, WorkspacePermission::View);
    }

    public function create(User $user): bool
    {
        $workspace = Workspace::current();

        return $workspace !== null && $this->allows($user, $workspace->id, WorkspacePermission::ManageResources);
    }

    public function update(User $user, Debt $debt): bool
    {
        return $this->allows($user, $debt->workspace_id, WorkspacePermission::ManageResources);
    }

    public function delete(User $user, Debt $debt): bool
    {
        return $this->allows($user, $debt->workspace_id, WorkspacePermission::ManageResources);
    }

    public function pay(User $user, Debt $debt): bool
    {
        return $this->allows($user, $debt->workspace_id, WorkspacePermission::CreateTransaction);
    }
}
