<?php

namespace App\Http\Controllers;

use App\Actions\Workspaces\CreateInvitation;
use App\Actions\Workspaces\RevokeInvitation;
use App\Http\Requests\Workspaces\CreateInvitationRequest;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class WorkspaceInvitationController extends Controller
{
    public function store(
        CreateInvitationRequest $request,
        Workspace $workspace,
        CreateInvitation $action,
    ): RedirectResponse {
        Gate::authorize('invite', $workspace);

        /** @var User $actor */
        $actor = $request->user();

        /** @var array{role: string, email?: string|null, expires_in_days?: int|null, max_uses?: int|null} $validated */
        $validated = $request->validated();
        $result = $action->handle($actor, $workspace, $validated);

        return back()
            ->with('invite_link', route('workspaces.join.show', $result['token']))
            ->with('toast', [
                'type' => 'success',
                'message' => __('workspace.messages.invite_created'),
            ]);
    }

    public function destroy(
        Workspace $workspace,
        WorkspaceInvitation $invitation,
        RevokeInvitation $action,
    ): RedirectResponse {
        Gate::authorize('invite', $workspace);
        abort_unless($invitation->workspace_id === $workspace->id, 404);

        $action->handle($invitation);

        return back()->with('toast', [
            'type' => 'info',
            'message' => __('workspace.messages.invite_revoked'),
        ]);
    }
}
