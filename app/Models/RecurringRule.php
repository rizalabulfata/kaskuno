<?php

namespace App\Models;

use App\Enums\RecurringFrequency;
use App\Enums\TransactionType;
use App\Models\Concerns\BelongsToWorkspace;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $workspace_id
 * @property int|null $user_id
 * @property TransactionType $type
 * @property int $account_id
 * @property int|null $to_account_id
 * @property int|null $category_id
 * @property int $amount
 * @property string|null $note
 * @property RecurringFrequency $frequency
 * @property int $interval
 * @property Carbon $starts_on
 * @property Carbon|null $ends_on
 * @property Carbon $next_run_on
 * @property Carbon|null $last_run_on
 * @property bool $auto_post
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Workspace $workspace
 * @property-read User|null $user
 * @property-read Account $account
 * @property-read Category|null $category
 */
class RecurringRule extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'workspace_id',
        'user_id',
        'type',
        'account_id',
        'to_account_id',
        'category_id',
        'amount',
        'note',
        'frequency',
        'interval',
        'starts_on',
        'ends_on',
        'next_run_on',
        'last_run_on',
        'auto_post',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'type' => TransactionType::class,
            'amount' => 'integer',
            'frequency' => RecurringFrequency::class,
            'interval' => 'integer',
            'starts_on' => 'date',
            'ends_on' => 'date',
            'next_run_on' => 'date',
            'last_run_on' => 'date',
            'auto_post' => 'boolean',
            'is_active' => 'boolean',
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
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function computeNextRunDate(CarbonImmutable $from): CarbonImmutable
    {
        return match ($this->frequency) {
            RecurringFrequency::Daily => $from->addDays($this->interval),
            RecurringFrequency::Weekly => $from->addWeeks($this->interval),
            RecurringFrequency::Monthly => $from->addMonthsNoOverflow($this->interval),
            RecurringFrequency::Yearly => $from->addYearsNoOverflow($this->interval),
        };
    }
}
