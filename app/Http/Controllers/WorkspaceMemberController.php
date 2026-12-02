<?php

namespace App\Http\Controllers;

use App\Actions\Workspaces\ChangeMemberRole;
use App\Actions\Workspaces\LeaveWorkspace;
use App\Actions\Workspaces\RemoveMember;
use App\Actions\Workspaces\TransferOwnership;
use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use App\Models\WorkspaceMember;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class WorkspaceMemberController extends Controller
{
    public function index(Workspace $workspace): Response
    {
        Gate::authorize('view', $workspace);

        $members = WorkspaceMember::query()
            ->where('workspace_id', $workspace->id)
            ->with('user:id,name,email')
            ->orderBy('id')
            ->get()
            ->map(fn (WorkspaceMember $m): array => [
                'id' => $m->id,
                'user_id' => $m->user_id,
                'name' => $m->user->name,
                'email' => $m->user->email,
                'role' => $m->role->value,
                'role_label' => $m->role->label(),
                'joined_at' => $m->joined_at->toDateString(),
            ])
            ->values();

        $invitations = Gate::allows('invite', $workspace)
            ? WorkspaceInvitation::query()
                ->where('workspace_id', $workspace->id)
                ->whereNull('revoked_at')
                ->where('expires_at', '>', now())
                ->orderByDesc('id')
                ->get()
                ->map(fn (WorkspaceInvitation $inv): array => [
                    'id' => $inv->id,
                    'role' => $inv->role->value,
                    'role_label' => $inv->role->label(),
                    'email' => $inv->email,
                    'max_uses' => $inv->max_uses,
                    'used_count' => $inv->used_count,
                    'expires_at' => $inv->expires_at->toIso8601String(),
                ])
                ->values()
            : [];

        return Inertia::render('workspaces/Members', [
            'targetWorkspace' => [
                'id' => $workspace->id,
                'name' => $workspace->name,
                'type' => $workspace->type->value,
                'is_personal' => $workspace->isPersonal(),
                'owner_id' => $workspace->owner_id,
            ],
            'members' => $members,
            'invitations' => $invitations,
        ]);
    }

    public function update(
        Request $request,
        Workspace $workspace,
        WorkspaceMember $member,
        ChangeMemberRole $action,
    ): RedirectResponse {
        Gate::authorize('view', $workspace);

        /** @var User $actor */
        $actor = $request->user();

        /** @var array{role: string} $validated */
        $validated = $request->validate([
            'role' => ['required', Rule::in([
                WorkspaceRole::Admin->value,
                WorkspaceRole::Member->value,
                WorkspaceRole::Viewer->value,
            ])],
        ]);

        $action->handle($actor, $workspace, $member, WorkspaceRole::from($validated['role']));

        return back()->with('toast', [
            'type' => 'success',
            'message' => __('workspace.messages.role_changed'),
        ]);
    }

    public function destroy(
        Request $request,
        Workspace $workspace,
        WorkspaceMember $member,
        RemoveMember $action,
    ): RedirectResponse {
        Gate::authorize('view', $workspace);

        /** @var User $actor */
        $actor = $request->user();
        $action->handle($actor, $workspace, $member);

        return back()->with('toast', [
            'type' => 'info',
            'message' => __('workspace.messages.member_removed'),
        ]);
    }

    public function leave(Request $request, Workspace $workspace, LeaveWorkspace $action): RedirectResponse
    {
        Gate::authorize('view', $workspace);

        /** @var User $actor */
        $actor = $request->user();
        $action->handle($actor, $workspace);

        return redirect()->route('dashboard')->with('toast', [
            'type' => 'info',
            'message' => __('workspace.messages.left'),
        ]);
    }

    public function transfer(Request $request, Workspace $workspace, TransferOwnership $action): RedirectResponse
    {
        Gate::authorize('view', $workspace);

        /** @var User $actor */
        $actor = $request->user();

        /** @var array{member_id: int} $validated */
        $validated = $request->validate([
            'member_id' => ['required', 'integer'],
        ]);

        /** @var WorkspaceMember $target */
        $target = WorkspaceMember::query()
            ->where('workspace_id', $workspace->id)
            ->findOrFail($validated['member_id']);

        $action->handle($actor, $workspace, $target);

        return back()->with('toast', [
            'type' => 'success',
            'message' => __('workspace.messages.ownership_transferred'),
        ]);
    }
}
