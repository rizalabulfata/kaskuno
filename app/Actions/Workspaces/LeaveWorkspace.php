<?php

namespace App\Actions\Workspaces;

use App\Actions\Activity\LogActivity;
use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use Illuminate\Validation\ValidationException;

final class LeaveWorkspace
{
    public function __construct(
        private readonly LogActivity $logActivity,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(User $actor, Workspace $workspace): void
    {
        /** @var WorkspaceMember|null $membership */
        $membership = WorkspaceMember::query()
            ->where('workspace_id', $workspace->id)
            ->where('user_id', $actor->id)
            ->first();

        if ($membership === null) {
            throw ValidationException::withMessages([
                'workspace' => 'Anda bukan anggota workspace ini.',
            ]);
        }

        if ($membership->role === WorkspaceRole::Owner) {
            throw ValidationException::withMessages([
                'workspace' => 'Pemilik tidak dapat keluar sebelum memindahkan kepemilikan.',
            ]);
        }

        $membership->delete();

        if ($actor->current_workspace_id === $workspace->id) {
            $personal = $actor->personalWorkspace();
            $actor->forceFill(['current_workspace_id' => $personal?->id])->saveQuietly();
        }

        $this->logActivity->handle($workspace, $actor, 'member.left');
    }
}
