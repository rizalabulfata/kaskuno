<?php

namespace App\Console\Commands;

use App\Models\InboundMessage;
use Illuminate\Console\Command;

class PruneInboundMessagesCommand extends Command
{
    protected $signature = 'inbound-messages:prune';

    protected $description = 'Delete inbound chat messages older than 30 days';

    public function handle(): int
    {
        $deleted = InboundMessage::query()
            ->where('received_at', '<', now()->subDays(30))
            ->delete();

        $this->info("Pruned {$deleted} inbound message(s).");

        return self::SUCCESS;
    }
}
