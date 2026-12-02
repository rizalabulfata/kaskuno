<?php

namespace App\Actions\Capture;

use App\Capture\DTO\ParsedTransaction;
use App\Enums\DraftSource;
use App\Enums\DraftStatus;
use App\Models\CaptureDraft;
use App\Models\ChannelIdentity;
use App\Models\User;
use App\Models\Workspace;

final class CreateDraft
{
    public function handle(
        Workspace $workspace,
        User $user,
        DraftSource $source,
        string $inputType,
        ParsedTransaction $parsed,
        ?ChannelIdentity $identity = null,
        ?string $rawText = null,
        ?int $attachmentId = null,
    ): CaptureDraft {
        $ttlHours = (int) config('capture.draft_ttl_hours', 24);

        return CaptureDraft::query()->create([
            'workspace_id' => $workspace->id,
            'user_id' => $user->id,
            'identity_id' => $identity?->id,
            'source' => $source,
            'input_type' => $inputType,
            'raw_text' => $rawText,
            'attachment_id' => $attachmentId,
            'parsed' => $parsed->toArray(),
            'confidence' => $parsed->confidence,
            'state' => null,
            'status' => DraftStatus::Pending,
            'expires_at' => now()->addHours($ttlHours),
        ]);
    }
}
