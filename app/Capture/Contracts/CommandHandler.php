<?php

namespace App\Capture\Contracts;

use App\Capture\DTO\OutboundMessage;
use App\Models\ChannelIdentity;
use App\Models\User;
use App\Models\Workspace;

interface CommandHandler
{
    /**
     * @return list<string>
     */
    public function names(): array;

    public function handle(
        ChannelIdentity $identity,
        User $user,
        Workspace $workspace,
        string $args,
    ): OutboundMessage;
}
