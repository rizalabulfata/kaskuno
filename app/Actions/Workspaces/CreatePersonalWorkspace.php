<?php

namespace App\Actions\Workspaces;

use App\Enums\WorkspaceRole;
use App\Enums\WorkspaceType;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use Illuminate\Support\Facades\DB;

final class CreatePersonalWorkspace
{
    public function handle(User $user): Workspace
    {
        return DB::transaction(function () use ($user): Workspace {
            $existing = $user->personalWorkspace();
            if ($existing !== null) {
                $this->ensureMembershipAndCurrent($user, $existing);

                return $existing;
            }

            $workspace = Workspace::query()->create([
                'name' => 'Pribadi',
                'type' => WorkspaceType::Personal,
                'icon' => 'user',
                'color' => '#2F7F79',
                'currency' => 'IDR',
                'timezone' => $user->timezone ?: 'Asia/Jakarta',
                'period_start_day' => $user->period_start_day ?: 1,
                'owner_id' => $user->id,
            ]);

            $this->ensureMembershipAndCurrent($user, $workspace);

            return $workspace;
        });
    }

    private function ensureMembershipAndCurrent(User $user, Workspace $workspace): void
    {
        WorkspaceMember::query()->firstOrCreate(
            [
                'workspace_id' => $workspace->id,
                'user_id' => $user->id,
            ],
            [
                'role' => WorkspaceRole::Owner,
                'joined_at' => now(),
            ],
        );

        if ($user->current_workspace_id === null) {
            $user->forceFill(['current_workspace_id' => $workspace->id])->saveQuietly();
        }
    }
}
