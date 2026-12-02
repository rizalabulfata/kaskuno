<?php

namespace App\Policies;

use App\Enums\WorkspacePermission;
use App\Models\Budget;
use App\Models\User;
use App\Models\Workspace;
use App\Policies\Concerns\ChecksWorkspace;

class BudgetPolicy
{
    use ChecksWorkspace;

    public function viewAny(User $user): bool
    {
        $workspace = Workspace::current();

        return $workspace !== null && $this->allows($user, $workspace->id, WorkspacePermission::View);
    }

    public function create(User $user): bool
    {
        $workspace = Workspace::current();

        return $workspace !== null && $this->allows($user, $workspace->id, WorkspacePermission::ManageResources);
    }

    public function update(User $user, Budget $budget): bool
    {
        return $this->allows($user, $budget->workspace_id, WorkspacePermission::ManageResources);
    }

    public function delete(User $user, Budget $budget): bool
    {
        return $this->allows($user, $budget->workspace_id, WorkspacePermission::ManageResources);
    }
}
