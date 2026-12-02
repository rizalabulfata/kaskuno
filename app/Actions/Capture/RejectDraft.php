<?php

namespace App\Actions\Capture;

use App\Enums\DraftStatus;
use App\Models\CaptureDraft;

final class RejectDraft
{
    public function handle(CaptureDraft $draft): void
    {
        if ($draft->status !== DraftStatus::Pending) {
            return;
        }

        $draft->forceFill([
            'status' => DraftStatus::Rejected,
            'state' => null,
        ])->save();
    }
}
