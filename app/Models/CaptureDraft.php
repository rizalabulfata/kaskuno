<?php

namespace App\Models;

use App\Enums\DraftSource;
use App\Enums\DraftStatus;
use App\Models\Concerns\BelongsToWorkspace;
use Database\Factories\CaptureDraftFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $workspace_id
 * @property int $user_id
 * @property int|null $identity_id
 * @property DraftSource $source
 * @property string $input_type
 * @property string|null $raw_text
 * @property int|null $attachment_id
 * @property array{
 *     type?: string,
 *     amount?: int|null,
 *     occurred_on?: string|null,
 *     account_id?: int|null,
 *     to_account_id?: int|null,
 *     category_id?: int|null,
 *     note?: string|null,
 *     merchant?: string|null,
 *     items?: list<array{name: string, qty: int|float, unit_price: int, total: int}>,
 *     confidence?: int,
 *     candidate_category_ids?: list<int>
 * } $parsed
 * @property int $confidence
 * @property array{awaiting?: string, attempts?: int, requested_at?: string}|null $state
 * @property DraftStatus $status
 * @property int|null $transaction_id
 * @property string|null $channel_message_ref
 * @property Carbon $expires_at
 * @property Carbon|null $confirmed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Workspace $workspace
 * @property-read User $user
 * @property-read ChannelIdentity|null $identity
 * @property-read Attachment|null $attachment
 * @property-read Transaction|null $transaction
 */
class CaptureDraft extends Model
{
    use BelongsToWorkspace;

    /** @use HasFactory<CaptureDraftFactory> */
    use HasFactory;

    protected $fillable = [
        'workspace_id',
        'user_id',
        'identity_id',
        'source',
        'input_type',
        'raw_text',
        'attachment_id',
        'parsed',
        'confidence',
        'state',
        'status',
        'transaction_id',
        'channel_message_ref',
        'expires_at',
        'confirmed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source' => DraftSource::class,
            'parsed' => 'array',
            'confidence' => 'integer',
            'state' => 'array',
            'status' => DraftStatus::class,
            'expires_at' => 'datetime',
            'confirmed_at' => 'datetime',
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
     * @return BelongsTo<ChannelIdentity, $this>
     */
    public function identity(): BelongsTo
    {
        return $this->belongsTo(ChannelIdentity::class, 'identity_id');
    }

    /**
     * @return BelongsTo<Attachment, $this>
     */
    public function attachment(): BelongsTo
    {
        return $this->belongsTo(Attachment::class);
    }

    /**
     * @return BelongsTo<Transaction, $this>
     */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }
}
