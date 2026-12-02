<?php

namespace App\Models;

use App\Enums\DebtDirection;
use App\Enums\DebtKind;
use App\Enums\DebtStatus;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $workspace_id
 * @property int|null $user_id
 * @property DebtDirection $direction
 * @property DebtKind $kind
 * @property string $counterparty
 * @property int $principal
 * @property int $interest_amount
 * @property int $remaining
 * @property Carbon $started_on
 * @property Carbon|null $due_on
 * @property int|null $installment_count
 * @property int $installment_paid_count
 * @property int|null $installment_amount
 * @property int|null $installment_day
 * @property string|null $note
 * @property DebtStatus $status
 * @property Carbon|null $paid_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Workspace $workspace
 * @property-read User|null $user
 */
class Debt extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'workspace_id',
        'user_id',
        'direction',
        'kind',
        'counterparty',
        'principal',
        'interest_amount',
        'remaining',
        'started_on',
        'due_on',
        'installment_count',
        'installment_paid_count',
        'installment_amount',
        'installment_day',
        'note',
        'status',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'direction' => DebtDirection::class,
            'kind' => DebtKind::class,
            'principal' => 'integer',
            'interest_amount' => 'integer',
            'remaining' => 'integer',
            'started_on' => 'date',
            'due_on' => 'date',
            'installment_count' => 'integer',
            'installment_paid_count' => 'integer',
            'installment_amount' => 'integer',
            'installment_day' => 'integer',
            'status' => DebtStatus::class,
            'paid_at' => 'datetime',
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
     * @return HasMany<Transaction, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Transaction::class, 'debt_id');
    }

    public function totalObligation(): int
    {
        return $this->principal + $this->interest_amount;
    }

    public function isInstallment(): bool
    {
        return $this->installment_count !== null && $this->installment_count > 0;
    }
}
