<?php

namespace App\Actions\Workspaces;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class DeleteWorkspace
{
    /**
     * @throws ValidationException
     */
    public function handle(User $actor, Workspace $workspace, string $confirmName): void
    {
        if ($workspace->isPersonal()) {
            throw ValidationException::withMessages([
                'workspace' => 'Workspace pribadi tidak dapat dihapus.',
            ]);
        }

        if (trim($confirmName) !== $workspace->name) {
            throw ValidationException::withMessages([
                'confirm_name' => 'Nama workspace tidak cocok.',
            ]);
        }

        DB::transaction(function () use ($actor, $workspace): void {
            $personal = $actor->personalWorkspace();

            User::query()
                ->where('current_workspace_id', $workspace->id)
                ->update(['current_workspace_id' => null]);

            $workspace->delete();

            if ($personal !== null && $actor->fresh()?->current_workspace_id === null) {
                $actor->forceFill(['current_workspace_id' => $personal->id])->saveQuietly();
            }
        });
    }
}
