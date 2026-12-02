<?php

namespace App\Console\Commands;

use App\Actions\Transactions\CreateTransaction;
use App\Models\RecurringRule;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class ProcessRecurringRulesCommand extends Command
{
    protected $signature = 'recurring:run';

    protected $description = 'Execute due auto-post recurring transaction rules idempotently';

    public function handle(CreateTransaction $createTransaction): int
    {
        $processed = 0;

        RecurringRule::query()
            ->where('is_active', true)
            ->where('auto_post', true)
            ->with(['user', 'workspace.owner'])
            ->chunkById(100, function ($rules) use (&$processed, $createTransaction): void {
                foreach ($rules as $rule) {
                    $workspace = $rule->workspace;
                    $actor = $rule->user ?? $workspace->owner;
                    $timezone = $workspace->timezone ?: 'Asia/Jakarta';
                    $today = CarbonImmutable::now($timezone)->toDateString();
                    $dueDate = $rule->next_run_on->toDateString();

                    if ($dueDate > $today) {
                        continue;
                    }

                    if ($rule->last_run_on !== null && $rule->last_run_on->toDateString() === $dueDate) {
                        continue;
                    }

                    $createTransaction->handle($actor, $workspace, [
                        'type' => $rule->type,
                        'account_id' => $rule->account_id,
                        'to_account_id' => $rule->to_account_id,
                        'category_id' => $rule->category_id,
                        'amount' => $rule->amount,
                        'occurred_on' => $dueDate,
                        'note' => $rule->note,
                        'recurring_rule_id' => $rule->id,
                        'idempotency_key' => "recurring-{$rule->id}-{$dueDate}",
                    ]);

                    $nextDate = $rule->computeNextRunDate(CarbonImmutable::parse($dueDate));
                    $rule->last_run_on = Carbon::parse($dueDate);
                    $rule->next_run_on = Carbon::parse($nextDate->toDateString());

                    if ($rule->ends_on !== null && $nextDate->gt($rule->ends_on)) {
                        $rule->is_active = false;
                    }

                    $rule->save();
                    $processed++;
                }
            });

        $this->info("Processed {$processed} recurring rule(s).");

        return self::SUCCESS;
    }
}
