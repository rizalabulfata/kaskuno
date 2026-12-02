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

final class TodayCommand implements CommandHandler
{
    public function names(): array
    {
        return ['hariini', 'hari ini'];
    }

    public function handle(
        ChannelIdentity $identity,
        User $user,
        Workspace $workspace,
        string $args,
    ): OutboundMessage {
        $tz = $workspace->timezone ?: 'Asia/Jakarta';
        $today = CarbonImmutable::now($tz)->toDateString();

        $rows = Transaction::query()
            ->inWorkspace($workspace)
            ->whereDate('occurred_on', $today)
            ->where('is_scheduled', false)
            ->get(['type', 'amount']);

        $income = (int) $rows->where('type', TransactionType::Income)->sum('amount');
        $expense = (int) $rows->where('type', TransactionType::Expense)->sum('amount');
        $count = $rows->count();

        $lines = [
            '<b>Ringkasan Hari Ini ('.TelegramChannel::escapeHtml($workspace->name).')</b>',
            '• Masuk: '.Money::format($income),
            '• Keluar: '.Money::format($expense),
            '• Jumlah transaksi: '.$count,
        ];

        return new OutboundMessage(
            chatId: $identity->external_id,
            text: implode("\n", $lines),
        );
    }
}
