<?php

namespace App\Http\Middleware;

use App\Actions\Workspaces\CreatePersonalWorkspace;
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

        $workspace = $this->resolveCurrentWorkspace($user);
        app()->instance('workspace.current', $workspace);
        $user->setRelation('currentWorkspace', $workspace);

        return $next($request);
    }

    private function resolveCurrentWorkspace(User $user): Workspace
    {
        if ($user->current_workspace_id !== null) {
            /** @var WorkspaceMember|null $membership */
            $membership = WorkspaceMember::query()
                ->where('workspace_id', $user->current_workspace_id)
                ->where('user_id', $user->id)
                ->with(['workspace' => fn ($q) => $q->whereNull('archived_at')])
                ->first();

            if ($membership?->workspace instanceof Workspace) {
                return $membership->workspace;
            }
        }

        $personal = $this->createPersonalWorkspace->handle($user);
        if ($user->current_workspace_id !== $personal->id) {
            $user->forceFill(['current_workspace_id' => $personal->id])->saveQuietly();
        }

        return $personal;
    }
}
