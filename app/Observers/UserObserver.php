<?php

namespace App\Observers;

use App\Actions\Workspaces\CreatePersonalWorkspace;
use App\Models\User;
use App\Models\Workspace;

final class UserObserver
{
    public function __construct(
        private readonly CreatePersonalWorkspace $createPersonalWorkspace,
    ) {}

    public function created(User $user): void
    {
        $this->createPersonalWorkspace->handle($user);
    }

    public function deleting(User $user): void
    {
        $ownedWorkspaces = Workspace::query()
            ->where('owner_id', $user->id)
            ->withCount('members')
            ->get();

        foreach ($ownedWorkspaces as $workspace) {
            if ($workspace->members_count <= 1) {
                $workspace->delete();
            }
        }
    }
}
