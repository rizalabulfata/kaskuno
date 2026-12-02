<?php

namespace App\Capture\Commands;

use App\Capture\Channels\TelegramChannel;
use App\Capture\Contracts\CommandHandler;
use App\Capture\DTO\OutboundMessage;
use App\Enums\TransactionType;
use App\Models\ChannelIdentity;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Money;
use Carbon\CarbonImmutable;

final class WeekCommand implements CommandHandler
{
    public function names(): array
    {
        return ['minggu'];
    }

    public function handle(
        ChannelIdentity $identity,
        User $user,
        Workspace $workspace,
        string $args,
    ): OutboundMessage {
        $tz = $workspace->timezone ?: 'Asia/Jakarta';
        $end = CarbonImmutable::now($tz)->toDateString();
        $start = CarbonImmutable::now($tz)->subDays(6)->toDateString();

        $rows = Transaction::query()
            ->inWorkspace($workspace)
            ->whereDate('occurred_on', '>=', $start)
            ->whereDate('occurred_on', '<=', $end)
            ->where('is_scheduled', false)
            ->get(['type', 'amount']);

        $income = (int) $rows->where('type', TransactionType::Income)->sum('amount');
        $expense = (int) $rows->where('type', TransactionType::Expense)->sum('amount');

        $lines = [
            '<b>Ringkasan 7 Hari ('.TelegramChannel::escapeHtml($workspace->name).')</b>',
            '• Masuk: '.Money::format($income),
            '• Keluar: '.Money::format($expense),
            '• Selisih: '.Money::format($income - $expense),
        ];

        return new OutboundMessage(
            chatId: $identity->external_id,
            text: implode("\n", $lines),
        );
    }
}
