<?php

namespace App\Capture\Commands;

use App\Capture\Contracts\CommandHandler;
use App\Capture\DTO\OutboundMessage;
use App\Models\ChannelIdentity;
use App\Models\User;
use App\Models\Workspace;

final class UnlinkCommand implements CommandHandler
{
    public function names(): array
    {
        return ['putus'];
    }

    public function handle(
        ChannelIdentity $identity,
        User $user,
        Workspace $workspace,
        string $args,
    ): OutboundMessage {
        $chatId = $identity->external_id;
        $identity->delete();

        return new OutboundMessage(
            chatId: $chatId,
            text: (string) __('capture.unlinked', [], 'id'),
        );
    }
}
