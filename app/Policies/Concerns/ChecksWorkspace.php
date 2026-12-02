<?php

namespace App\Policies\Concerns;

use App\Enums\WorkspacePermission;
use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\WorkspaceMember;
use App\Policies\WorkspacePolicy;
use Illuminate\Http\Request;

trait ChecksWorkspace
{
    protected function roleInWorkspace(User $user, int $workspaceId): ?WorkspaceRole
    {
        $cacheKey = "{$user->id}:{$workspaceId}";
        $request = app()->bound('request') ? request() : null;

        if ($request instanceof Request) {
            /** @var array<string, WorkspaceRole|false> $cached */
            $cached = $request->attributes->get('_workspace_role_cache', []);
            if (array_key_exists($cacheKey, $cached)) {
                return $cached[$cacheKey] instanceof WorkspaceRole ? $cached[$cacheKey] : null;
            }
        }

        /** @var WorkspaceMember|null $membership */
        $membership = WorkspaceMember::query()
            ->where('workspace_id', $workspaceId)
            ->where('user_id', $user->id)
            ->first(['id', 'role']);

        $role = $membership?->role;

        if ($request instanceof Request) {
            /** @var array<string, WorkspaceRole|false> $cached */
            $cached = $request->attributes->get('_workspace_role_cache', []);
            $cached[$cacheKey] = $role ?? false;
            $request->attributes->set('_workspace_role_cache', $cached);
        }

        return $role;
    }

    protected function allows(User $user, int $workspaceId, WorkspacePermission $permission): bool
    {
        $role = $this->roleInWorkspace($user, $workspaceId);
        if ($role === null) {
            return false;
        }

        return WorkspacePolicy::roleAllows($role, $permission);
    }

    /**
     * @return list<string>
     */
    public static function permissionsForRole(WorkspaceRole $role): array
    {
        $permissions = [];
        foreach (WorkspacePermission::cases() as $permission) {
            if (WorkspacePolicy::roleAllows($role, $permission)) {
                $permissions[] = $permission->value;
            }
        }

        return $permissions;
    }
}
