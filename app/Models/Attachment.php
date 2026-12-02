<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Database\Factories\AttachmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

/**
 * @property int $id
 * @property int $workspace_id
 * @property int|null $user_id
 * @property string $disk
 * @property string $path
 * @property string|null $thumb_path
 * @property string $mime
 * @property int $size
 * @property string $sha256
 * @property int|null $width
 * @property int|null $height
 * @property string|null $attachable_type
 * @property int|null $attachable_id
 * @property Carbon|null $expires_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Workspace $workspace
 * @property-read User|null $user
 */
class Attachment extends Model
{
    use BelongsToWorkspace;

    /** @use HasFactory<AttachmentFactory> */
    use HasFactory;

    protected $fillable = [
        'workspace_id',
        'user_id',
        'disk',
        'path',
        'thumb_path',
        'mime',
        'size',
        'sha256',
        'width',
        'height',
        'attachable_type',
        'attachable_id',
        'expires_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'expires_at' => 'datetime',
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
     * @return MorphTo<Model, $this>
     */
    public function attachable(): MorphTo
    {
        return $this->morphTo();
    }

    public function signedUrl(int $minutes = 30): string
    {
        return URL::temporarySignedRoute('attachments.show', now()->addMinutes($minutes), [
            'attachment' => $this->id,
        ]);
    }
}
