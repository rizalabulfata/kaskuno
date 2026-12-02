<?php

namespace App\Capture\Commands;

use App\Capture\Channels\TelegramChannel;
use App\Capture\Contracts\CommandHandler;
use App\Capture\DTO\Button;
use App\Capture\DTO\OutboundMessage;
use App\Models\ChannelIdentity;
use App\Models\User;
use App\Models\Workspace;

final class WorkspaceCommand implements CommandHandler
{
    public function names(): array
    {
        return ['ws'];
    }

    public function handle(
        ChannelIdentity $identity,
        User $user,
        Workspace $workspace,
        string $args,
    ): OutboundMessage {
        $workspaces = $user->workspaces()
            ->whereNull('workspaces.archived_at')
            ->orderBy('workspaces.id')
            ->get();

        $buttons = [];
        foreach ($workspaces as $ws) {
            $prefix = $ws->id === $workspace->id ? '✓ ' : '';
            $buttons[] = new Button(
                label: $prefix.$ws->name,
                callbackData: "w:{$ws->id}",
            );
        }

        return new OutboundMessage(
            chatId: $identity->external_id,
            text: 'Workspace aktif: <b>'.TelegramChannel::escapeHtml($workspace->name).'</b>. Pilih workspace:',
            buttons: $buttons,
        );
    }
}
