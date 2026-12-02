<?php

namespace App\Capture\Commands;

use App\Capture\Contracts\CommandHandler;
use App\Capture\DTO\OutboundMessage;
use App\Models\CaptureDraft;
use App\Models\ChannelIdentity;
use App\Models\User;
use App\Models\Workspace;

final class CancelCommand implements CommandHandler
{
    public function names(): array
    {
        return ['batal'];
    }

    public function handle(
        ChannelIdentity $identity,
        User $user,
        Workspace $workspace,
        string $args,
    ): OutboundMessage {
        CaptureDraft::query()
            ->where('identity_id', $identity->id)
            ->whereNotNull('state')
            ->update(['state' => null]);

        return new OutboundMessage(
            chatId: $identity->external_id,
            text: (string) __('capture.cancelled', [], 'id'),
        );
    }
}
