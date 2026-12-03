<?php

namespace App\Models;

use App\Enums\AccountType;
use App\Models\Concerns\BelongsToWorkspace;
use Database\Factories\AccountFactory;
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
 * @property AccountType $type
 * @property string $icon
 * @property string $color
 * @property int $initial_balance
 * @property int $balance
 * @property bool $include_in_total
 * @property int $sort_order
 * @property Carbon|null $archived_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Workspace $workspace
 * @property-read User|null $user
 */
class Account extends Model
{
    /** @use HasFactory<AccountFactory> */
    use BelongsToWorkspace, HasFactory;

    protected $fillable = [
        'workspace_id',
        'user_id',
        'name',
        'type',
        'icon',
        'color',
        'initial_balance',
        'balance',
        'include_in_total',
        'sort_order',
        'archived_at',
    ];

    protected static function booted(): void
    {
        static::saved(static function (self $account): void {
            DB::afterCommit(static function () use ($account): void {
                Cache::forget("workspace:{$account->workspace_id}:quick_add");
                Cache::forget("capture:accounts:{$account->workspace_id}");
            });
        });

        static::deleted(static function (self $account): void {
            DB::afterCommit(static function () use ($account): void {
                Cache::forget("workspace:{$account->workspace_id}:quick_add");
                Cache::forget("capture:accounts:{$account->workspace_id}");
            });
        });
    }

    protected function casts(): array
    {
        return [
            'type' => AccountType::class,
            'initial_balance' => 'integer',
            'balance' => 'integer',
            'include_in_total' => 'boolean',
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
     * @param  Builder<Account>  $query
     * @return Builder<Account>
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
