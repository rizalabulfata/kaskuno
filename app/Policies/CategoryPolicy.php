<?php

namespace App\Policies;

use App\Enums\WorkspacePermission;
use App\Models\Category;
use App\Models\User;
use App\Models\Workspace;
use App\Policies\Concerns\ChecksWorkspace;

class CategoryPolicy
{
    use ChecksWorkspace;

    public function viewAny(User $user): bool
    {
        $workspace = Workspace::current();

        return $workspace !== null && $this->allows($user, $workspace->id, WorkspacePermission::View);
    }

    public function view(User $user, Category $category): bool
    {
        return $this->allows($user, $category->workspace_id, WorkspacePermission::View);
    }

    public function create(User $user): bool
    {
        $workspace = Workspace::current();

        return $workspace !== null && $this->allows($user, $workspace->id, WorkspacePermission::ManageResources);
    }

    public function update(User $user, Category $category): bool
    {
        return ! $category->is_system
            && $this->allows($user, $category->workspace_id, WorkspacePermission::ManageResources);
    }

    public function delete(User $user, Category $category): bool
    {
        return ! $category->is_system
            && $this->allows($user, $category->workspace_id, WorkspacePermission::ManageResources);
    }
}
