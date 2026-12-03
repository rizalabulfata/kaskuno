<?php

namespace App\Models;

use App\Enums\TransactionType;
use App\Models\Concerns\BelongsToWorkspace;
use Database\Factories\TransactionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property int $workspace_id
 * @property int|null $user_id
 * @property int $account_id
 * @property int|null $to_account_id
 * @property int|null $category_id
 * @property TransactionType $type
 * @property int $amount
 * @property Carbon $occurred_on
 * @property string|null $note
 * @property int|null $debt_id
 * @property int|null $recurring_rule_id
 * @property bool $is_scheduled
 * @property string|null $idempotency_key
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Workspace $workspace
 * @property-read User|null $user
 * @property-read Account $account
 * @property-read Account|null $toAccount
 * @property-read Category|null $category
 */
class Transaction extends Model
{
    /** @use HasFactory<TransactionFactory> */
    use BelongsToWorkspace, HasFactory;

    protected $fillable = [
        'workspace_id',
        'user_id',
        'account_id',
        'to_account_id',
        'category_id',
        'type',
        'amount',
        'occurred_on',
        'note',
        'debt_id',
        'recurring_rule_id',
        'is_scheduled',
        'idempotency_key',
    ];

    protected static function booted(): void
    {
        static::saved(static function (self $transaction): void {
            DB::afterCommit(static fn () => Cache::forget("workspace:{$transaction->workspace_id}:quick_add"));
        });

        static::deleted(static function (self $transaction): void {
            DB::afterCommit(static fn () => Cache::forget("workspace:{$transaction->workspace_id}:quick_add"));
        });
    }

    protected function casts(): array
    {
        return [
            'type' => TransactionType::class,
            'amount' => 'integer',
            'occurred_on' => 'date',
            'is_scheduled' => 'boolean',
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
     * @return BelongsTo<Account, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /**
     * @return BelongsTo<Account, $this>
     */
    public function toAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'to_account_id');
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return MorphMany<Attachment, $this>
     */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    /**
     * @return HasOne<CaptureDraft, $this>
     */
    public function captureDraft(): HasOne
    {
        return $this->hasOne(CaptureDraft::class, 'transaction_id');
    }
}
