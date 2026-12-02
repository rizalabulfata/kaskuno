<?php

namespace App\Models;

use App\Enums\ChannelProvider;
use Database\Factories\ChannelIdentityFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property ChannelProvider $provider
 * @property string $external_id
 * @property string|null $external_username
 * @property int|null $default_workspace_id
 * @property int|null $account_id
 * @property string $locale
 * @property int|null $auto_save_threshold
 * @property int|null $retention_days
 * @property Carbon|null $verified_at
 * @property Carbon|null $last_seen_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 * @property-read Workspace|null $defaultWorkspace
 * @property-read Account|null $account
 */
class ChannelIdentity extends Model
{
    /** @use HasFactory<ChannelIdentityFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'provider',
        'external_id',
        'external_username',
        'default_workspace_id',
        'account_id',
        'locale',
        'auto_save_threshold',
        'retention_days',
        'verified_at',
        'last_seen_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'provider' => ChannelProvider::class,
            'auto_save_threshold' => 'integer',
            'retention_days' => 'integer',
            'verified_at' => 'datetime',
            'last_seen_at' => 'datetime',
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
     * @return BelongsTo<Workspace, $this>
     */
    public function defaultWorkspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class, 'default_workspace_id');
    }

    /**
     * @return BelongsTo<Account, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }
}
