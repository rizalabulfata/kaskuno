<?php

namespace App\Policies;

use App\Enums\WorkspacePermission;
use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use App\Policies\Concerns\ChecksWorkspace;

class WorkspacePolicy
{
    use ChecksWorkspace;

    public static function roleAllows(WorkspaceRole $role, WorkspacePermission $permission): bool
    {
        return match ($permission) {
            WorkspacePermission::View => true,
            WorkspacePermission::CreateTransaction,
            WorkspacePermission::EditOwnTransaction => in_array($role, [
                WorkspaceRole::Owner,
                WorkspaceRole::Admin,
                WorkspaceRole::Member,
            ], true),
            WorkspacePermission::EditOthersTransaction,
            WorkspacePermission::ManageResources,
            WorkspacePermission::ManageMembers,
            WorkspacePermission::ChangeRoles,
            WorkspacePermission::ManageSettings => in_array($role, [
                WorkspaceRole::Owner,
                WorkspaceRole::Admin,
            ], true),
            WorkspacePermission::ManageOwnership => $role === WorkspaceRole::Owner,
            WorkspacePermission::Leave => $role !== WorkspaceRole::Owner,
        };
    }

    public function view(User $user, Workspace $workspace): bool
    {
        return $this->allows($user, $workspace->id, WorkspacePermission::View);
    }

    public function update(User $user, Workspace $workspace): bool
    {
        return $this->allows($user, $workspace->id, WorkspacePermission::ManageSettings);
    }

    public function delete(User $user, Workspace $workspace): bool
    {
        if ($workspace->isPersonal()) {
            return false;
        }

        return $this->allows($user, $workspace->id, WorkspacePermission::ManageOwnership);
    }

    public function archive(User $user, Workspace $workspace): bool
    {
        if ($workspace->isPersonal()) {
            return false;
        }

        return $this->allows($user, $workspace->id, WorkspacePermission::ManageOwnership);
    }

    public function invite(User $user, Workspace $workspace): bool
    {
        if ($workspace->isPersonal()) {
            return false;
        }

        return $this->allows($user, $workspace->id, WorkspacePermission::ManageMembers);
    }

    public function canChangeMemberRole(
        User $actor,
        Workspace $workspace,
        WorkspaceRole $fromRole,
        WorkspaceRole $toRole,
    ): bool {
        $actorRole = $this->roleInWorkspace($actor, $workspace->id);
        if ($actorRole === null || $fromRole === WorkspaceRole::Owner || $toRole === WorkspaceRole::Owner) {
            return false;
        }

        if ($actorRole === WorkspaceRole::Owner) {
            return true;
        }

        if ($actorRole === WorkspaceRole::Admin) {
            $allowedRoles = [WorkspaceRole::Member, WorkspaceRole::Viewer];

            return in_array($fromRole, $allowedRoles, true) && in_array($toRole, $allowedRoles, true);
        }

        return false;
    }

    public function canRemoveMember(
        User $actor,
        Workspace $workspace,
        WorkspaceRole $targetRole,
    ): bool {
        if ($targetRole === WorkspaceRole::Owner) {
            return false;
        }

        $actorRole = $this->roleInWorkspace($actor, $workspace->id);
        if ($actorRole === WorkspaceRole::Owner) {
            return true;
        }

        if ($actorRole === WorkspaceRole::Admin) {
            return in_array($targetRole, [WorkspaceRole::Member, WorkspaceRole::Viewer], true);
        }

        return false;
    }
}
