<?php

namespace App\Actions\Workspaces;

use App\Actions\Activity\LogActivity;
use App\Enums\WorkspaceRole;
use App\Enums\WorkspaceType;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CreateWorkspace
{
    public function __construct(
        private readonly ApplyWorkspaceTemplate $applyTemplate,
        private readonly LogActivity $logActivity,
    ) {}

    /**
     * @param  array{
     *     name: string,
     *     type: WorkspaceType|string,
     *     icon?: string,
     *     color?: string,
     *     timezone?: string,
     *     period_start_day?: int,
     *     starts_on?: string|null,
     *     ends_on?: string|null,
     *     create_default_account?: bool,
     * }  $data
     *
     * @throws ValidationException
     */
    public function handle(User $actor, array $data, bool $switchToNew = true): Workspace
    {
        $type = $data['type'] instanceof WorkspaceType
            ? $data['type']
            : WorkspaceType::from($data['type']);

        if ($type === WorkspaceType::Personal) {
            throw ValidationException::withMessages([
                'type' => 'Workspace pribadi tidak dapat dibuat secara manual.',
            ]);
        }

        $maxPerUser = (int) config('workspaces.max_per_user', 10);
        if ($actor->workspaces()->count() >= $maxPerUser) {
            throw ValidationException::withMessages([
                'name' => "Batas maksimal {$maxPerUser} workspace tercapai.",
            ]);
        }

        return DB::transaction(function () use ($actor, $data, $type, $switchToNew): Workspace {
            $workspace = Workspace::query()->create([
                'name' => $data['name'],
                'type' => $type,
                'icon' => $data['icon'] ?? 'users',
                'color' => $data['color'] ?? '#2F7F79',
                'currency' => 'IDR',
                'timezone' => $data['timezone'] ?? ($actor->timezone ?: 'Asia/Jakarta'),
                'period_start_day' => $data['period_start_day'] ?? ($actor->period_start_day ?: 1),
                'owner_id' => $actor->id,
                'starts_on' => $type === WorkspaceType::Event ? ($data['starts_on'] ?? null) : null,
                'ends_on' => $type === WorkspaceType::Event ? ($data['ends_on'] ?? null) : null,
            ]);

            WorkspaceMember::query()->create([
                'workspace_id' => $workspace->id,
                'user_id' => $actor->id,
                'role' => WorkspaceRole::Owner,
                'joined_at' => now(),
            ]);

            $this->applyTemplate->handle(
                $workspace,
                $actor,
                (bool) ($data['create_default_account'] ?? true),
            );

            if ($switchToNew) {
                $actor->forceFill(['current_workspace_id' => $workspace->id])->saveQuietly();
            }

            $this->logActivity->handle($workspace, $actor, 'workspace.created', $workspace, [
                'name' => $workspace->name,
            ]);

            return $workspace;
        });
    }
}
