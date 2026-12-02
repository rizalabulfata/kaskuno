<?php

namespace App\Http\Controllers;

use App\Actions\Workspaces\AcceptInvitation;
use App\Models\User;
use App\Models\WorkspaceInvitation;
use App\Models\WorkspaceMember;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class JoinWorkspaceController extends Controller
{
    public function show(Request $request, string $token): Response
    {
        $invitation = WorkspaceInvitation::query()
            ->where('token_hash', hash('sha256', $token))
            ->with(['workspace:id,name,type,icon,color,archived_at', 'creator:id,name'])
            ->first();

        $status = 'valid';
        if ($invitation === null) {
            $status = 'not_found';
        } elseif ($invitation->isRevoked()) {
            $status = 'revoked';
        } elseif ($invitation->isExpired()) {
            $status = 'expired';
        } elseif ($invitation->isExhausted() || $invitation->workspace->isPersonal() || $invitation->workspace->isArchived()) {
            $status = 'unavailable';
        }

        $user = $request->user();
        if (! $user instanceof User && $status === 'valid') {
            $request->session()->put('pending_invite_token', $token);
            redirect()->setIntendedUrl(route('workspaces.join.show', $token));
        }

        $alreadyMember = false;
        if ($user instanceof User && $invitation !== null) {
            $alreadyMember = WorkspaceMember::query()
                ->where('workspace_id', $invitation->workspace_id)
                ->where('user_id', $user->id)
                ->exists();
        }

        return Inertia::render('workspaces/Join', [
            'token' => $token,
            'status' => $status,
            'alreadyMember' => $alreadyMember,
            'invitation' => $invitation !== null ? [
                'workspace_name' => $invitation->workspace->name,
                'workspace_type' => $invitation->workspace->type->label(),
                'role' => $invitation->role->value,
                'role_label' => $invitation->role->label(),
                'inviter_name' => $invitation->creator?->name,
            ] : null,
        ]);
    }

    public function accept(Request $request, string $token, AcceptInvitation $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $workspace = $action->handle($user, $token);
        $request->session()->forget('pending_invite_token');

        return redirect()->route('dashboard')->with('toast', [
            'type' => 'success',
            'message' => __('workspace.messages.joined', ['name' => $workspace->name]),
        ]);
    }
}
