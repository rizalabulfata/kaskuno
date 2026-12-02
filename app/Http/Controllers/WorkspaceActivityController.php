<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Workspace;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class WorkspaceActivityController extends Controller
{
    public function index(Workspace $workspace): Response
    {
        Gate::authorize('view', $workspace);

        $paginator = ActivityLog::query()
            ->inWorkspace($workspace)
            ->with('user:id,name')
            ->orderByDesc('id')
            ->cursorPaginate(30)
            ->withQueryString();

        $items = collect($paginator->items())->map(fn (ActivityLog $log): array => [
            'id' => $log->id,
            'event' => $log->event,
            'message' => $log->formattedMessage(),
            'actor_name' => $log->user->name ?? __('workspace.former_member'),
            'occurred_on' => $log->created_at->timezone($workspace->timezone ?: 'Asia/Jakarta')->toDateString(),
            'created_at' => $log->created_at->toIso8601String(),
        ])->values();

        return Inertia::render('workspaces/Activity', [
            'targetWorkspace' => [
                'id' => $workspace->id,
                'name' => $workspace->name,
            ],
            'activities' => $items,
            'nextCursor' => $paginator->nextCursor()?->encode(),
        ]);
    }
}
