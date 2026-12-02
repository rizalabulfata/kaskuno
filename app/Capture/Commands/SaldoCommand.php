<?php

namespace App\Capture\Commands;

use App\Capture\Channels\TelegramChannel;
use App\Capture\Contracts\CommandHandler;
use App\Capture\DTO\OutboundMessage;
use App\Models\Account;
use App\Models\ChannelIdentity;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Money;

final class SaldoCommand implements CommandHandler
{
    public function names(): array
    {
        return ['saldo'];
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
                text: 'Belum ada akun aktif di workspace '.TelegramChannel::escapeHtml($workspace->name).'.',
            );
        }

        $total = 0;
        $lines = ['<b>Saldo '.TelegramChannel::escapeHtml($workspace->name).'</b>'];

        foreach ($accounts as $account) {
            if ($account->include_in_total) {
                $total += $account->balance;
            }
            $suffix = $account->include_in_total ? '' : ' <i>(di luar total)</i>';
            $lines[] = '• '.TelegramChannel::escapeHtml($account->name).': '.Money::format($account->balance).$suffix;
        }

        $lines[] = '';
        $lines[] = '<b>Total: '.Money::format($total).'</b>';

        return new OutboundMessage(
            chatId: $identity->external_id,
            text: implode("\n", $lines),
        );
    }
}
