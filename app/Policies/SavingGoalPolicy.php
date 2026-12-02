<?php

namespace App\Policies;

use App\Enums\WorkspacePermission;
use App\Models\SavingGoal;
use App\Models\User;
use App\Models\Workspace;
use App\Policies\Concerns\ChecksWorkspace;

class SavingGoalPolicy
{
    use ChecksWorkspace;

    public function viewAny(User $user): bool
    {
        $workspace = Workspace::current();

        return $workspace !== null && $this->allows($user, $workspace->id, WorkspacePermission::View);
    }

    public function view(User $user, SavingGoal $goal): bool
    {
        return $this->allows($user, $goal->workspace_id, WorkspacePermission::View);
    }

    public function create(User $user): bool
    {
        $workspace = Workspace::current();

        return $workspace !== null && $this->allows($user, $workspace->id, WorkspacePermission::ManageResources);
    }

    public function update(User $user, SavingGoal $goal): bool
    {
        return $this->allows($user, $goal->workspace_id, WorkspacePermission::ManageResources);
    }

    public function delete(User $user, SavingGoal $goal): bool
    {
        return $this->allows($user, $goal->workspace_id, WorkspacePermission::ManageResources);
    }

    public function recordEntry(User $user, SavingGoal $goal): bool
    {
        return $this->allows($user, $goal->workspace_id, WorkspacePermission::CreateTransaction);
    }
}
