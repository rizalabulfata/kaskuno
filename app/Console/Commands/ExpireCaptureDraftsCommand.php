<?php

namespace App\Console\Commands;

use App\Actions\Capture\ExpireDrafts;
use Illuminate\Console\Command;

class ExpireCaptureDraftsCommand extends Command
{
    protected $signature = 'capture:expire-drafts';

    protected $description = 'Mark expired pending capture drafts and update their channel cards';

    public function handle(ExpireDrafts $action): int
    {
        $count = $action->handle();
        $this->info("Expired {$count} draft(s).");

        return self::SUCCESS;
    }
}
