<?php

namespace App\Actions\Workspaces;

use App\Models\WorkspaceInvitation;

final class RevokeInvitation
{
    public function handle(WorkspaceInvitation $invitation): WorkspaceInvitation
    {
        if ($invitation->revoked_at === null) {
            $invitation->update(['revoked_at' => now()]);
        }

        return $invitation;
    }
}
