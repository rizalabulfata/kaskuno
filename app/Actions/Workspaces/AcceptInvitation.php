<?php

namespace App\Actions\Workspaces;

use App\Actions\Activity\LogActivity;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use App\Models\WorkspaceMember;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AcceptInvitation
{
    public function __construct(
        private readonly LogActivity $logActivity,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(User $user, string $plaintextToken): Workspace
    {
        $hash = hash('sha256', $plaintextToken);

        return DB::transaction(function () use ($user, $hash): Workspace {
            /** @var WorkspaceInvitation|null $invitation */
            $invitation = WorkspaceInvitation::query()
                ->where('token_hash', $hash)
                ->lockForUpdate()
                ->first();

            if ($invitation === null) {
                throw ValidationException::withMessages([
                    'token' => 'Tautan undangan tidak ditemukan.',
                ]);
            }

            if ($invitation->isRevoked()) {
                throw ValidationException::withMessages([
                    'token' => 'Undangan ini telah dicabut.',
                ]);
            }

            if ($invitation->isExpired()) {
                throw ValidationException::withMessages([
                    'token' => 'Undangan ini sudah kedaluwarsa.',
                ]);
            }

            if ($invitation->isExhausted()) {
                throw ValidationException::withMessages([
                    'token' => 'Batas penggunaan undangan telah habis.',
                ]);
            }

            /** @var Workspace $workspace */
            $workspace = $invitation->workspace;

            if ($workspace->isPersonal() || $workspace->isArchived()) {
                throw ValidationException::withMessages([
                    'token' => 'Workspace ini tidak menerima anggota baru.',
                ]);
            }

            $alreadyMember = WorkspaceMember::query()
                ->where('workspace_id', $workspace->id)
                ->where('user_id', $user->id)
                ->exists();

            if ($alreadyMember) {
                throw ValidationException::withMessages([
                    'token' => 'Anda sudah menjadi anggota workspace ini.',
                ]);
            }

            $maxMembers = (int) config('workspaces.max_members', 50);
            $memberCount = WorkspaceMember::query()
                ->where('workspace_id', $workspace->id)
                ->count();

            if ($memberCount >= $maxMembers) {
                throw ValidationException::withMessages([
                    'token' => "Workspace sudah mencapai batas {$maxMembers} anggota.",
                ]);
            }

            WorkspaceMember::query()->create([
                'workspace_id' => $workspace->id,
                'user_id' => $user->id,
                'role' => $invitation->role,
                'invited_by' => $invitation->created_by,
                'joined_at' => now(),
            ]);

            $invitation->increment('used_count');
            $user->forceFill(['current_workspace_id' => $workspace->id])->saveQuietly();

            $this->logActivity->handle($workspace, $user, 'member.joined', $workspace, [
                'role' => $invitation->role->label(),
            ]);

            return $workspace;
        });
    }
}
