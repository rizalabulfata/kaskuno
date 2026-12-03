<?php

namespace App\Http\Controllers;

use App\Actions\Workspaces\ArchiveWorkspace;
use App\Actions\Workspaces\CreateWorkspace;
use App\Actions\Workspaces\DeleteWorkspace;
use App\Actions\Workspaces\UpdateWorkspace;
use App\Enums\WorkspaceType;
use App\Http\Requests\Workspaces\DeleteWorkspaceRequest;
use App\Http\Requests\Workspaces\StoreWorkspaceRequest;
use App\Http\Requests\Workspaces\UpdateWorkspaceRequest;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class WorkspaceController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $workspaces = WorkspaceMember::query()
            ->where('user_id', $user->id)
            ->with(['workspace' => fn ($q) => $q->withCount('members')])
            ->orderBy('id')
            ->get()
            ->map(function (WorkspaceMember $m) use ($user): array {
                $ws = $m->workspace;

                return [
                    'id' => $ws->id,
                    'name' => $ws->name,
                    'type' => $ws->type->value,
                    'type_label' => $ws->type->label(),
                    'icon' => $ws->icon,
                    'color' => $ws->color,
                    'role' => $m->role->value,
                    'role_label' => $m->role->label(),
                    'members_count' => (int) ($ws->members_count ?? 1),
                    'is_personal' => $ws->isPersonal(),
                    'is_current' => $ws->id === $user->current_workspace_id,
                    'archived_at' => $ws->archived_at?->toIso8601String(),
                ];
            })
            ->values();

        return Inertia::render('workspaces/Index', [
            'workspaceList' => $workspaces,
            'workspaceTypes' => Inertia::once(fn (): array => array_map(
                fn (WorkspaceType $type): array => [
                    'value' => $type->value,
                    'label' => $type->label(),
                ],
                array_values(array_filter(
                    WorkspaceType::cases(),
                    fn (WorkspaceType $t): bool => $t !== WorkspaceType::Personal,
                )),
            )),
            'timezones' => Inertia::once(fn (): array => DateTimeZone::listIdentifiers()),
        ]);
    }

    public function store(StoreWorkspaceRequest $request, CreateWorkspace $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        /** @var array{name: string, type: string, icon?: string, color?: string, timezone?: string, period_start_day?: int, starts_on?: string|null, ends_on?: string|null, create_default_account?: bool} $validated */
        $validated = $request->validated();
        $action->handle($user, $validated);

        return redirect()->route('dashboard')->with('toast', [
            'type' => 'success',
            'message' => __('workspace.messages.created'),
        ]);
    }

    public function settings(Workspace $workspace): Response
    {
        Gate::authorize('view', $workspace);

        return Inertia::render('workspaces/Settings', [
            'targetWorkspace' => [
                'id' => $workspace->id,
                'name' => $workspace->name,
                'type' => $workspace->type->value,
                'type_label' => $workspace->type->label(),
                'icon' => $workspace->icon,
                'color' => $workspace->color,
                'timezone' => $workspace->timezone,
                'period_start_day' => $workspace->period_start_day,
                'starts_on' => $workspace->starts_on?->toDateString(),
                'ends_on' => $workspace->ends_on?->toDateString(),
                'is_personal' => $workspace->isPersonal(),
                'archived_at' => $workspace->archived_at?->toIso8601String(),
            ],
            'timezones' => Inertia::once(fn (): array => DateTimeZone::listIdentifiers()),
        ]);
    }

    public function update(UpdateWorkspaceRequest $request, Workspace $workspace, UpdateWorkspace $action): RedirectResponse
    {
        Gate::authorize('update', $workspace);

        /** @var User $user */
        $user = $request->user();

        /** @var array{name?: string, icon?: string, color?: string, timezone?: string, period_start_day?: int, starts_on?: string|null, ends_on?: string|null} $validated */
        $validated = $request->validated();
        $action->handle($user, $workspace, $validated);

        return back()->with('toast', [
            'type' => 'success',
            'message' => __('workspace.messages.updated'),
        ]);
    }

    public function archive(Request $request, Workspace $workspace, ArchiveWorkspace $action): RedirectResponse
    {
        Gate::authorize('archive', $workspace);

        /** @var User $user */
        $user = $request->user();
        $restore = $request->boolean('restore');

        $action->handle($user, $workspace, ! $restore);

        return back()->with('toast', [
            'type' => 'info',
            'message' => $restore ? __('workspace.messages.restored') : __('workspace.messages.archived'),
        ]);
    }

    public function destroy(DeleteWorkspaceRequest $request, Workspace $workspace, DeleteWorkspace $action): RedirectResponse
    {
        Gate::authorize('delete', $workspace);

        /** @var User $user */
        $user = $request->user();

        /** @var array{confirm_name: string} $validated */
        $validated = $request->validated();
        $action->handle($user, $workspace, $validated['confirm_name']);

        return redirect()->route('workspaces.index')->with('toast', [
            'type' => 'success',
            'message' => __('workspace.messages.deleted'),
        ]);
    }

    public function switch(Request $request, Workspace $workspace): RedirectResponse
    {
        Gate::authorize('view', $workspace);
        abort_if($workspace->isArchived(), 403);

        /** @var User $user */
        $user = $request->user();

        $isMember = WorkspaceMember::query()
            ->where('workspace_id', $workspace->id)
            ->where('user_id', $user->id)
            ->exists();

        abort_unless($isMember, 403);

        $user->forceFill(['current_workspace_id' => $workspace->id])->saveQuietly();

        return redirect()->route('dashboard')->with('toast', [
            'type' => 'info',
            'message' => __('workspace.messages.switched', ['name' => $workspace->name]),
        ]);
    }
}
