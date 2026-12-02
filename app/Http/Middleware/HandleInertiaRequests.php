<?php

namespace App\Http\Middleware;

use App\Enums\DraftStatus;
use App\Enums\WorkspaceRole;
use App\Models\Account;
use App\Models\CaptureDraft;
use App\Models\Category;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use App\Policies\Concerns\ChecksWorkspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'locale' => app()->getLocale(),
            'translations' => [
                'app' => trans('app'),
            ],
            'auth' => [
                'user' => $request->user(),
            ],
            'workspace' => fn (): ?array => $this->sharedCurrentWorkspace($request),
            'workspaces' => fn (): array => $this->sharedWorkspaces($request),
            'inviteLink' => fn (): mixed => $request->session()->get('invite_link'),
            'pendingInboxCount' => function () use ($request): int {
                if (! (bool) config('capture.enabled')) {
                    return 0;
                }
                $user = $request->user();
                if ($user === null || ! Schema::hasTable('capture_drafts')) {
                    return 0;
                }
                $workspace = Workspace::current() ?? $user->currentWorkspace ?? $user->personalWorkspace();
                if (! $workspace instanceof Workspace) {
                    return 0;
                }

                return (int) Cache::remember(
                    "capture:inbox_count:{$workspace->id}",
                    now()->addSeconds(30),
                    fn (): int => CaptureDraft::query()
                        ->inWorkspace($workspace)
                        ->where('status', DraftStatus::Pending->value)
                        ->where('expires_at', '>', now())
                        ->count(),
                );
            },
            'quickAdd' => function () use ($request): array {
                $user = $request->user();
                if ($user === null || ! Schema::hasTable('accounts') || ! Schema::hasTable('categories')) {
                    return ['accounts' => [], 'categories' => []];
                }

                $workspace = Workspace::current() ?? $user->currentWorkspace ?? $user->personalWorkspace();
                if (! $workspace instanceof Workspace) {
                    return ['accounts' => [], 'categories' => []];
                }

                return [
                    'accounts' => Account::query()
                        ->inWorkspace($workspace)
                        ->active()
                        ->orderBy('sort_order')
                        ->get(['id', 'name', 'balance']),
                    'categories' => Category::query()
                        ->inWorkspace($workspace)
                        ->where('is_system', false)
                        ->active()
                        ->orderBy('sort_order')
                        ->get(['id', 'name', 'type', 'color']),
                ];
            },
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /**
     * @return array{id: int, name: string, type: string, icon: string, color: string, role: string, member_count: int, permissions: list<string>}|null
     */
    private function sharedCurrentWorkspace(Request $request): ?array
    {
        $user = $request->user();
        if (! $user instanceof User || ! Schema::hasTable('workspaces')) {
            return null;
        }

        $workspace = Workspace::current() ?? $user->currentWorkspace ?? $user->personalWorkspace();
        if (! $workspace instanceof Workspace) {
            return null;
        }

        $memberships = $this->memoizedMemberships($request, $user);
        $membership = $memberships[$workspace->id] ?? null;
        $role = $membership->role ?? WorkspaceRole::Viewer;
        $memberCount = $workspace->members()->count();

        return [
            'id' => $workspace->id,
            'name' => $workspace->name,
            'type' => $workspace->type->value,
            'icon' => $workspace->icon,
            'color' => $workspace->color,
            'role' => $role->value,
            'member_count' => $memberCount,
            'permissions' => ChecksWorkspace::permissionsForRole($role),
        ];
    }

    /**
     * @return list<array{id: int, name: string, type: string, icon: string, color: string, role: string}>
     */
    private function sharedWorkspaces(Request $request): array
    {
        $user = $request->user();
        if (! $user instanceof User || ! Schema::hasTable('workspaces')) {
            return [];
        }

        $memberships = $this->memoizedMemberships($request, $user);

        $list = [];
        foreach ($memberships as $membership) {
            $ws = $membership->workspace;
            if ($ws->isArchived()) {
                continue;
            }

            $list[] = [
                'id' => $ws->id,
                'name' => $ws->name,
                'type' => $ws->type->value,
                'icon' => $ws->icon,
                'color' => $ws->color,
                'role' => $membership->role->value,
            ];
        }

        return $list;
    }

    /**
     * @return array<int, WorkspaceMember>
     */
    private function memoizedMemberships(Request $request, User $user): array
    {
        $attrKey = "_shared_workspace_memberships_{$user->id}";
        if ($request->attributes->has($attrKey)) {
            /** @var array<int, WorkspaceMember> $cached */
            $cached = $request->attributes->get($attrKey);

            return $cached;
        }

        /** @var array<int, WorkspaceMember> $memberships */
        $memberships = WorkspaceMember::query()
            ->where('user_id', $user->id)
            ->with(['workspace:id,name,type,icon,color,archived_at'])
            ->get(['id', 'workspace_id', 'user_id', 'role'])
            ->keyBy('workspace_id')
            ->all();

        $request->attributes->set($attrKey, $memberships);

        return $memberships;
    }
}
