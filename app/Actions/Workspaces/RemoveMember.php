<?php

namespace App\Actions\Workspaces;

use App\Actions\Activity\LogActivity;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use App\Policies\WorkspacePolicy;
use Illuminate\Validation\ValidationException;

final class RemoveMember
{
    public function __construct(
        private readonly WorkspacePolicy $policy,
        private readonly LogActivity $logActivity,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(User $actor, Workspace $workspace, WorkspaceMember $member): void
    {
        if ($member->workspace_id !== $workspace->id) {
            throw ValidationException::withMessages([
                'member' => 'Anggota tidak berada di workspace ini.',
            ]);
        }

        if (! $this->policy->canRemoveMember($actor, $workspace, $member->role)) {
            throw ValidationException::withMessages([
                'member' => 'Anda tidak memiliki izin untuk mengeluarkan anggota ini.',
            ]);
        }

        $targetUser = $member->user;
        $targetName = $targetUser->name;

        $member->delete();

        if ($targetUser->current_workspace_id === $workspace->id) {
            $personal = $targetUser->personalWorkspace();
            $targetUser->forceFill(['current_workspace_id' => $personal?->id])->saveQuietly();
        }

        $this->logActivity->handle($workspace, $actor, 'member.removed', null, [
            'target' => $targetName,
        ]);
    }
}
