<?php

namespace App\Console\Commands;

use App\Capture\Storage\AttachmentStorage;
use App\Models\Attachment;
use Illuminate\Console\Command;

class PruneAttachmentsCommand extends Command
{
    protected $signature = 'attachments:prune';

    protected $description = 'Delete expired receipt attachments and their files';

    public function handle(AttachmentStorage $storage): int
    {
        $expired = Attachment::query()
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->get();

        $count = 0;
        foreach ($expired as $attachment) {
            $storage->deleteFiles($attachment);
            $count++;
        }

        $this->info("Pruned {$count} attachment(s).");

        return self::SUCCESS;
    }
}
