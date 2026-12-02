<?php

namespace App\Actions\Workspaces;

use App\Actions\Activity\LogActivity;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Validation\ValidationException;

final class ArchiveWorkspace
{
    public function __construct(
        private readonly LogActivity $logActivity,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(User $actor, Workspace $workspace, bool $archive = true): Workspace
    {
        if ($workspace->isPersonal()) {
            throw ValidationException::withMessages([
                'workspace' => 'Workspace pribadi tidak dapat diarsipkan.',
            ]);
        }

        $workspace->update([
            'archived_at' => $archive ? now() : null,
        ]);

        if ($archive && $actor->current_workspace_id === $workspace->id) {
            $personal = $actor->personalWorkspace();
            $actor->forceFill(['current_workspace_id' => $personal?->id])->saveQuietly();
        }

        $this->logActivity->handle(
            $workspace,
            $actor,
            $archive ? 'workspace.archived' : 'workspace.restored',
            $workspace,
        );

        return $workspace;
    }
}
