<?php

namespace App\Jobs;

use App\Capture\MessageRouter;
use App\Models\InboundMessage;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessInboundMessage implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [10, 60, 300];

    public function __construct(
        public readonly int $inboundMessageId,
    ) {}

    public function uniqueId(): string
    {
        return (string) $this->inboundMessageId;
    }

    public function handle(MessageRouter $router): void
    {
        $message = InboundMessage::query()->find($this->inboundMessageId);
        if ($message === null) {
            return;
        }

        $router->route($message);
    }
}
