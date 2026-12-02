<?php

namespace App\Capture\Commands;

use App\Capture\Channels\TelegramChannel;
use App\Capture\Contracts\CommandHandler;
use App\Capture\DTO\OutboundMessage;
use App\Models\ChannelIdentity;
use App\Models\User;
use App\Models\Workspace;
use App\Queries\BudgetProgressQuery;
use App\Support\Money;

final class BudgetCommand implements CommandHandler
{
    public function __construct(
        private readonly BudgetProgressQuery $query,
    ) {}

    public function names(): array
    {
        return ['budget', 'anggaran'];
    }

    public function handle(
        ChannelIdentity $identity,
        User $user,
        Workspace $workspace,
        string $args,
    ): OutboundMessage {
        $items = $this->query->forWorkspace($workspace)
            ->sortByDesc('percentage')
            ->take(5)
            ->values();

        if ($items->isEmpty()) {
            return new OutboundMessage(
                chatId: $identity->external_id,
                text: 'Belum ada anggaran di workspace '.TelegramChannel::escapeHtml($workspace->name).'.',
            );
        }

        $lines = ['<b>Top Anggaran '.TelegramChannel::escapeHtml($workspace->name).'</b>'];
        foreach ($items as $item) {
            $lines[] = sprintf(
                '• %s: %d%% (%s / %s)',
                TelegramChannel::escapeHtml($item['category_name']),
                $item['percentage'],
                Money::format($item['spent']),
                Money::format($item['effective_limit']),
            );
        }

        return new OutboundMessage(
            chatId: $identity->external_id,
            text: implode("\n", $lines),
        );
    }
}
