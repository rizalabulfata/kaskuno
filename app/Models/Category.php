<?php

namespace App\Models;

use App\Enums\CategoryType;
use App\Models\Concerns\BelongsToWorkspace;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property int $workspace_id
 * @property int|null $user_id
 * @property string $name
 * @property CategoryType $type
 * @property string $icon
 * @property string $color
 * @property bool $is_system
 * @property int $sort_order
 * @property Carbon|null $archived_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Workspace $workspace
 * @property-read User|null $user
 */
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use BelongsToWorkspace, HasFactory;

    protected $fillable = [
        'workspace_id',
        'user_id',
        'name',
        'type',
        'icon',
        'color',
        'is_system',
        'sort_order',
        'archived_at',
    ];

    protected static function booted(): void
    {
        static::saved(static function (self $category): void {
            DB::afterCommit(static function () use ($category): void {
                Cache::forget("workspace:{$category->workspace_id}:quick_add");
                Cache::forget("capture:categories:{$category->workspace_id}:income");
                Cache::forget("capture:categories:{$category->workspace_id}:expense");
            });
        });

        static::deleted(static function (self $category): void {
            DB::afterCommit(static function () use ($category): void {
                Cache::forget("workspace:{$category->workspace_id}:quick_add");
                Cache::forget("capture:categories:{$category->workspace_id}:income");
                Cache::forget("capture:categories:{$category->workspace_id}:expense");
            });
        });
    }

    protected function casts(): array
    {
        return [
            'type' => CategoryType::class,
            'is_system' => 'boolean',
            'sort_order' => 'integer',
            'archived_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @param  Builder<Category>  $query
     * @return Builder<Category>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }
}
