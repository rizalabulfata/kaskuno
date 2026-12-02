<?php

namespace App\Actions\Activity;

use App\Models\ActivityLog;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Model;
use Throwable;

class LogActivity
{
    /**
     * @param  array<string, scalar|null>  $properties
     */
    public function handle(
        Workspace|int $workspace,
        ?User $actor,
        string $event,
        ?Model $subject = null,
        array $properties = [],
    ): void {
        try {
            $workspaceId = $workspace instanceof Workspace ? $workspace->id : $workspace;

            ActivityLog::query()->create([
                'workspace_id' => $workspaceId,
                'user_id' => $actor?->id,
                'event' => $event,
                'subject_type' => $subject?->getMorphClass(),
                'subject_id' => $subject?->getKey(),
                'properties' => $properties,
                'created_at' => now(),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
