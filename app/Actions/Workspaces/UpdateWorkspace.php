<?php

namespace App\Actions\Workspaces;

use App\Actions\Activity\LogActivity;
use App\Enums\WorkspaceType;
use App\Models\User;
use App\Models\Workspace;

final class UpdateWorkspace
{
    public function __construct(
        private readonly LogActivity $logActivity,
    ) {}

    /**
     * @param  array{
     *     name?: string,
     *     icon?: string,
     *     color?: string,
     *     timezone?: string,
     *     period_start_day?: int,
     *     starts_on?: string|null,
     *     ends_on?: string|null,
     * }  $data
     */
    public function handle(User $actor, Workspace $workspace, array $data): Workspace
    {
        $payload = array_filter([
            'name' => $data['name'] ?? null,
            'icon' => $data['icon'] ?? null,
            'color' => $data['color'] ?? null,
            'timezone' => $data['timezone'] ?? null,
            'period_start_day' => $data['period_start_day'] ?? null,
        ], fn (mixed $v): bool => $v !== null);

        if ($workspace->type === WorkspaceType::Event) {
            if (array_key_exists('starts_on', $data)) {
                $payload['starts_on'] = $data['starts_on'];
            }
            if (array_key_exists('ends_on', $data)) {
                $payload['ends_on'] = $data['ends_on'];
            }
        }

        if ($payload !== []) {
            $workspace->update($payload);
            $this->logActivity->handle($workspace, $actor, 'workspace.updated', $workspace);
        }

        return $workspace;
    }
}
