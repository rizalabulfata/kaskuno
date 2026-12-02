<?php

namespace App\Actions\Workspaces;

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class CreateInvitation
{
    /**
     * @param  array{
     *     role: WorkspaceRole|string,
     *     email?: string|null,
     *     expires_in_days?: int|null,
     *     max_uses?: int|null,
     * }  $data
     * @return array{invitation: WorkspaceInvitation, token: string}
     *
     * @throws ValidationException
     */
    public function handle(User $actor, Workspace $workspace, array $data): array
    {
        if ($workspace->isPersonal()) {
            throw ValidationException::withMessages([
                'workspace' => 'Workspace pribadi tidak dapat menerima undangan.',
            ]);
        }

        $role = $data['role'] instanceof WorkspaceRole
            ? $data['role']
            : WorkspaceRole::from($data['role']);

        if ($role === WorkspaceRole::Owner) {
            throw ValidationException::withMessages([
                'role' => 'Peran pemilik tidak dapat diundang.',
            ]);
        }

        $maxActive = (int) config('workspaces.max_active_invites', 10);
        $activeCount = WorkspaceInvitation::query()
            ->where('workspace_id', $workspace->id)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->count();

        if ($activeCount >= $maxActive) {
            throw ValidationException::withMessages([
                'role' => "Maksimal {$maxActive} undangan aktif per workspace.",
            ]);
        }

        $token = Str::random(32);
        $ttlDays = max(1, (int) ($data['expires_in_days'] ?? config('workspaces.invite_ttl_days', 7)));
        $maxUses = array_key_exists('max_uses', $data) ? $data['max_uses'] : 1;

        $invitation = WorkspaceInvitation::query()->create([
            'workspace_id' => $workspace->id,
            'token_hash' => hash('sha256', $token),
            'role' => $role,
            'email' => $data['email'] ?? null,
            'created_by' => $actor->id,
            'expires_at' => now()->addDays($ttlDays),
            'max_uses' => $maxUses,
            'used_count' => 0,
        ]);

        return [
            'invitation' => $invitation,
            'token' => $token,
        ];
    }
}
