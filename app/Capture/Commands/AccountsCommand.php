<?php

namespace App\Capture\Commands;

use App\Capture\Channels\TelegramChannel;
use App\Capture\Contracts\CommandHandler;
use App\Capture\DTO\OutboundMessage;
use App\Models\Account;
use App\Models\ChannelIdentity;
use App\Models\User;
use App\Models\Workspace;

final class AccountsCommand implements CommandHandler
{
    public function names(): array
    {
        return ['akun'];
    }

    public function handle(
        ChannelIdentity $identity,
        User $user,
        Workspace $workspace,
        string $args,
    ): OutboundMessage {
        $accounts = Account::query()
            ->inWorkspace($workspace)
            ->active()
            ->orderBy('sort_order')
            ->get();

        if ($accounts->isEmpty()) {
            return new OutboundMessage(
                chatId: $identity->external_id,
                text: 'Belum ada akun aktif.',
            );
        }

        $lines = ['<b>Daftar Akun '.TelegramChannel::escapeHtml($workspace->name).'</b>'];
        foreach ($accounts as $account) {
            $lines[] = '• '.TelegramChannel::escapeHtml($account->name).' ('.$account->type->label().')';
        }

        return new OutboundMessage(
            chatId: $identity->external_id,
            text: implode("\n", $lines),
        );
    }
}
