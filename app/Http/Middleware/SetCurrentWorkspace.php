<?php

namespace App\Http\Middleware;

use App\Actions\Workspaces\CreatePersonalWorkspace;
use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetCurrentWorkspace
{
    public function __construct(
        private readonly CreatePersonalWorkspace $createPersonalWorkspace,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return $next($request);
        }

        $workspace = $this->resolveCurrentWorkspace($request, $user);
        app()->instance('workspace.current', $workspace);
        $user->setRelation('currentWorkspace', $workspace);

        return $next($request);
    }

    private function resolveCurrentWorkspace(Request $request, User $user): Workspace
    {
        /** @var array<int, WorkspaceMember> $memberships */
        $memberships = WorkspaceMember::query()
            ->where('user_id', $user->id)
            ->with(['workspace:id,name,type,icon,color,currency,timezone,period_start_day,owner_id,starts_on,ends_on,archived_at'])
            ->get(['id', 'workspace_id', 'user_id', 'role'])
            ->keyBy('workspace_id')
            ->all();

        $request->attributes->set("_shared_workspace_memberships_{$user->id}", $memberships);

        /** @var array<string, WorkspaceRole|false> $roleCache */
        $roleCache = $request->attributes->get('_workspace_role_cache', []);
        foreach ($memberships as $membership) {
            $roleCache["{$user->id}:{$membership->workspace_id}"] = $membership->role;
        }
        $request->attributes->set('_workspace_role_cache', $roleCache);

        if ($user->current_workspace_id !== null && isset($memberships[$user->current_workspace_id])) {
            $candidate = $memberships[$user->current_workspace_id]->workspace;
            if (! $candidate->isArchived()) {
                return $candidate;
            }
        }

        $personal = $this->createPersonalWorkspace->handle($user);
        if ($user->current_workspace_id !== $personal->id) {
            $user->forceFill(['current_workspace_id' => $personal->id])->saveQuietly();
        }

        // Refresh attribute caches if personal workspace was newly created
        if (! isset($memberships[$personal->id])) {
            $request->attributes->remove("_shared_workspace_memberships_{$user->id}");
        }

        return $personal;
    }
}
