<?php

namespace App\Actions\Workspaces;

use App\Actions\Activity\LogActivity;
use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class TransferOwnership
{
    public function __construct(
        private readonly LogActivity $logActivity,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(User $actor, Workspace $workspace, WorkspaceMember $targetMember): void
    {
        if ($workspace->isPersonal()) {
            throw ValidationException::withMessages([
                'workspace' => 'Kepemilikan workspace pribadi tidak dapat dipindahkan.',
            ]);
        }

        if ($workspace->owner_id !== $actor->id) {
            throw ValidationException::withMessages([
                'workspace' => 'Hanya pemilik yang dapat memindahkan kepemilikan.',
            ]);
        }

        if ($targetMember->workspace_id !== $workspace->id || $targetMember->user_id === $actor->id) {
            throw ValidationException::withMessages([
                'member_id' => 'Pilih anggota lain di workspace ini.',
            ]);
        }

        DB::transaction(function () use ($actor, $workspace, $targetMember): void {
            /** @var WorkspaceMember $ownerMember */
            $ownerMember = WorkspaceMember::query()
                ->where('workspace_id', $workspace->id)
                ->where('user_id', $actor->id)
                ->lockForUpdate()
                ->firstOrFail();

            $ownerMember->update(['role' => WorkspaceRole::Admin]);
            $targetMember->update(['role' => WorkspaceRole::Owner]);
            $workspace->update(['owner_id' => $targetMember->user_id]);

            $this->logActivity->handle($workspace, $actor, 'workspace.ownership_transferred', $workspace, [
                'target' => $targetMember->user->name,
            ]);
        });
    }
}
