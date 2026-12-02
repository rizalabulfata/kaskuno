<?php

namespace App\Capture\Commands;

use App\Capture\Contracts\CommandHandler;
use App\Capture\DTO\OutboundMessage;
use App\Models\ChannelIdentity;
use App\Models\User;
use App\Models\Workspace;

final class HelpCommand implements CommandHandler
{
    public function names(): array
    {
        return ['bantuan', 'help', 'start'];
    }

    public function handle(
        ChannelIdentity $identity,
        User $user,
        Workspace $workspace,
        string $args,
    ): OutboundMessage {
        return new OutboundMessage(
            chatId: $identity->external_id,
            text: (string) __('capture.help', [], 'id'),
        );
    }
}
