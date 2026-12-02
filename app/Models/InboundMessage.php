<?php

namespace App\Models;

use App\Enums\ChannelProvider;
use App\Enums\InboundMessageStatus;
use App\Enums\InboundMessageType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property ChannelProvider $provider
 * @property string $provider_message_id
 * @property int|null $identity_id
 * @property string $external_chat_id
 * @property InboundMessageType $type
 * @property array<string, mixed> $payload
 * @property InboundMessageStatus $status
 * @property string|null $error
 * @property Carbon $received_at
 * @property Carbon|null $processed_at
 */
class InboundMessage extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'provider',
        'provider_message_id',
        'identity_id',
        'external_chat_id',
        'type',
        'payload',
        'status',
        'error',
        'received_at',
        'processed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'provider' => ChannelProvider::class,
            'type' => InboundMessageType::class,
            'payload' => 'array',
            'status' => InboundMessageStatus::class,
            'received_at' => 'datetime',
            'processed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ChannelIdentity, $this>
     */
    public function identity(): BelongsTo
    {
        return $this->belongsTo(ChannelIdentity::class, 'identity_id');
    }

    /**
     * Persist an inbound message if its (provider, provider_message_id) has not been seen before.
     *
     * @param  array<string, mixed>  $payload
     */
    public static function recordIfNew(
        ChannelProvider $provider,
        string $providerMessageId,
        string $externalChatId,
        InboundMessageType $type,
        array $payload,
    ): ?self {
        $inserted = DB::table('inbound_messages')->insertOrIgnore([
            'provider' => $provider->value,
            'provider_message_id' => $providerMessageId,
            'external_chat_id' => $externalChatId,
            'type' => $type->value,
            'payload' => json_encode($payload, JSON_THROW_ON_ERROR),
            'status' => InboundMessageStatus::Received->value,
            'received_at' => now(),
        ]);

        if ($inserted === 0) {
            return null;
        }

        return self::query()
            ->where('provider', $provider->value)
            ->where('provider_message_id', $providerMessageId)
            ->first();
    }
}
