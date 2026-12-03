<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CaptureLearning extends Model
{
    use BelongsToWorkspace;

    protected static function booted(): void
    {
        static::saved(static function (self $learning): void {
            DB::afterCommit(static fn () => Cache::forget("capture:learnings:{$learning->workspace_id}"));
        });

        static::deleted(static function (self $learning): void {
            DB::afterCommit(static fn () => Cache::forget("capture:learnings:{$learning->workspace_id}"));
        });
    }

    protected $fillable = [
        'workspace_id',
        'token',
        'category_id',
        'account_id',
        'hits',
        'last_used_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hits' => 'integer',
            'last_used_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<Account, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }
}
