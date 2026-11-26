<?php

namespace App\Models;

use App\Enums\SavingEntryType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $saving_goal_id
 * @property int|null $account_id
 * @property SavingEntryType $type
 * @property int $amount
 * @property Carbon $occurred_on
 * @property string|null $note
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read SavingGoal $goal
 * @property-read Account|null $account
 */
class SavingEntry extends Model
{
    protected $fillable = [
        'saving_goal_id',
        'account_id',
        'type',
        'amount',
        'occurred_on',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'type' => SavingEntryType::class,
            'amount' => 'integer',
            'occurred_on' => 'date',
        ];
    }

    /**
     * @return BelongsTo<SavingGoal, $this>
     */
    public function goal(): BelongsTo
    {
        return $this->belongsTo(SavingGoal::class, 'saving_goal_id');
    }

    /**
     * @return BelongsTo<Account, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }
}
