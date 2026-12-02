<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $workspace_id
 * @property int|null $user_id
 * @property string $event
 * @property string|null $subject_type
 * @property int|null $subject_id
 * @property array<string, mixed>|null $properties
 * @property Carbon $created_at
 * @property-read Workspace $workspace
 * @property-read User|null $user
 */
class ActivityLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'workspace_id',
        'user_id',
        'event',
        'subject_type',
        'subject_id',
        'properties',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'properties' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @param  Builder<ActivityLog>  $query
     * @return Builder<ActivityLog>
     */
    public function scopeInWorkspace(Builder $query, Workspace|int $workspace): Builder
    {
        $workspaceId = $workspace instanceof Workspace ? $workspace->id : $workspace;

        return $query->where('workspace_id', $workspaceId);
    }

    public function formattedMessage(): string
    {
        $formerMember = __('workspace.former_member');
        $actorName = $this->user->name ?? (is_string($formerMember) ? $formerMember : 'Mantan anggota');
        $rawProps = is_array($this->properties) ? $this->properties : [];

        $replace = ['actor' => $actorName];
        foreach ($rawProps as $key => $value) {
            if (is_scalar($value)) {
                $replace[(string) $key] = (string) $value;
            }
        }

        $key = "activity.events.{$this->event}";
        $translated = __($key, $replace);

        if ($translated === $key) {
            return "{$actorName} ({$this->event})";
        }

        return $translated;
    }
}
