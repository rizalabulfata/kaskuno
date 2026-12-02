<?php

namespace Tests\Concerns;

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;

trait CreatesWorkspaces
{
    protected function workspaceFor(User $user): Workspace
    {
        if ($user->currentWorkspace !== null) {
            return $user->currentWorkspace;
        }

        $personal = $user->personalWorkspace();
        if ($personal !== null) {
            return $personal;
        }

        $workspace = Workspace::factory()->personal()->for($user, 'owner')->create();
        WorkspaceMember::factory()->owner()->create([
            'workspace_id' => $workspace->id,
            'user_id' => $user->id,
            'joined_at' => now(),
        ]);
        $user->forceFill(['current_workspace_id' => $workspace->id])->saveQuietly();

        return $workspace;
    }

    protected function memberOf(
        Workspace $workspace,
        User $user,
        WorkspaceRole $role = WorkspaceRole::Member,
    ): WorkspaceMember {
        return WorkspaceMember::query()->updateOrCreate(
            [
                'workspace_id' => $workspace->id,
                'user_id' => $user->id,
            ],
            [
                'role' => $role,
                'joined_at' => now(),
            ],
        );
    }

    protected function actingAsMember(
        Workspace $workspace,
        User $user,
        WorkspaceRole $role = WorkspaceRole::Member,
    ): static {
        $this->memberOf($workspace, $user, $role);
        $user->forceFill(['current_workspace_id' => $workspace->id])->saveQuietly();

        return $this->actingAs($user);
    }
}
