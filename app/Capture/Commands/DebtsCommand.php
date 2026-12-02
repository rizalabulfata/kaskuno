<?php

namespace App\Capture\Commands;

use App\Capture\Channels\TelegramChannel;
use App\Capture\Contracts\CommandHandler;
use App\Capture\DTO\OutboundMessage;
use App\Enums\DebtDirection;
use App\Enums\DebtStatus;
use App\Models\ChannelIdentity;
use App\Models\Debt;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Money;

final class DebtsCommand implements CommandHandler
{
    public function names(): array
    {
        return ['hutang'];
    }

    public function handle(
        ChannelIdentity $identity,
        User $user,
        Workspace $workspace,
        string $args,
    ): OutboundMessage {
        $debts = Debt::query()
            ->inWorkspace($workspace)
            ->where('status', DebtStatus::Active->value)
            ->orderByRaw('CASE WHEN due_on IS NULL THEN 1 ELSE 0 END')
            ->orderBy('due_on')
            ->get();

        if ($debts->isEmpty()) {
            return new OutboundMessage(
                chatId: $identity->external_id,
                text: 'Tidak ada hutang atau piutang aktif.',
            );
        }

        $payable = 0;
        $receivable = 0;
        foreach ($debts as $debt) {
            $remaining = $debt->remaining;
            if ($debt->direction === DebtDirection::Payable) {
                $payable += $remaining;
            } else {
                $receivable += $remaining;
            }
        }

        $lines = [
            '<b>Hutang &amp; Piutang '.TelegramChannel::escapeHtml($workspace->name).'</b>',
            '• Hutang: '.Money::format($payable),
            '• Piutang: '.Money::format($receivable),
        ];

        $nearest = $debts->first(fn (Debt $d): bool => $d->due_on !== null);
        if ($nearest !== null && $nearest->due_on !== null) {
            $lines[] = '';
            $lines[] = sprintf(
                'Jatuh tempo terdekat: %s (%s · %s)',
                TelegramChannel::escapeHtml($nearest->counterparty),
                $nearest->due_on->format('d M Y'),
                Money::format($nearest->remaining),
            );
        }

        return new OutboundMessage(
            chatId: $identity->external_id,
            text: implode("\n", $lines),
        );
    }
}
