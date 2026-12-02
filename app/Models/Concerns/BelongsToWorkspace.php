<?php

namespace App\Models\Concerns;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToWorkspace
{
    public static function bootBelongsToWorkspace(): void
    {
        static::creating(function (Model $model): void {
            /** @var int|null $workspaceId */
            $workspaceId = $model->getAttribute('workspace_id');
            if ($workspaceId !== null) {
                return;
            }

            /** @var int|null $userId */
            $userId = $model->getAttribute('user_id');
            if ($userId === null) {
                return;
            }

            $user = User::query()->find($userId);
            if ($user === null) {
                return;
            }

            $fallbackId = $user->current_workspace_id ?? $user->personalWorkspace()?->id;
            if ($fallbackId !== null) {
                $model->setAttribute('workspace_id', $fallbackId);
            }
        });
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeInWorkspace(Builder $query, Workspace|int $workspace): Builder
    {
        $workspaceId = $workspace instanceof Workspace ? $workspace->id : $workspace;

        return $query->where('workspace_id', $workspaceId);
    }
}
