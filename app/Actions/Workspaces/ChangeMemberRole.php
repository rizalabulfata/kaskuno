<?php

namespace App\Actions\Workspaces;

use App\Actions\Activity\LogActivity;
use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use App\Policies\WorkspacePolicy;
use Illuminate\Validation\ValidationException;

final class ChangeMemberRole
{
    public function __construct(
        private readonly WorkspacePolicy $policy,
        private readonly LogActivity $logActivity,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(User $actor, Workspace $workspace, WorkspaceMember $member, WorkspaceRole $newRole): WorkspaceMember
    {
        if ($member->workspace_id !== $workspace->id) {
            throw ValidationException::withMessages([
                'role' => 'Anggota tidak berada di workspace ini.',
            ]);
        }

        if (! $this->policy->canChangeMemberRole($actor, $workspace, $member->role, $newRole)) {
            throw ValidationException::withMessages([
                'role' => 'Anda tidak memiliki izin untuk mengubah peran ini.',
            ]);
        }

        $member->update(['role' => $newRole]);

        $this->logActivity->handle($workspace, $actor, 'member.role_changed', $member, [
            'target' => $member->user->name,
            'role' => $newRole->label(),
        ]);

        return $member;
    }
}
