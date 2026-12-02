<?php

namespace App\Console\Commands;

use App\Actions\Workspaces\CreatePersonalWorkspace;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BackfillWorkspacesCommand extends Command
{
    protected $signature = 'workspaces:backfill';

    protected $description = 'Create personal workspaces for existing users and backfill workspace_id on domain tables';

    /** @var list<string> */
    private const DOMAIN_TABLES = [
        'accounts',
        'categories',
        'transactions',
        'budgets',
        'debts',
        'saving_goals',
        'recurring_rules',
    ];

    public function handle(CreatePersonalWorkspace $createPersonalWorkspace): int
    {
        $processed = 0;

        User::query()->orderBy('id')->chunkById(100, function (Collection $users) use ($createPersonalWorkspace, &$processed): void {
            foreach ($users as $user) {
                DB::transaction(function () use ($user, $createPersonalWorkspace): void {
                    $workspace = $createPersonalWorkspace->handle($user);

                    foreach (self::DOMAIN_TABLES as $table) {
                        DB::table($table)
                            ->where('user_id', $user->id)
                            ->whereNull('workspace_id')
                            ->update(['workspace_id' => $workspace->id]);
                    }
                });

                $processed++;
            }
        });

        $this->info("Backfilled {$processed} user(s).");

        return self::SUCCESS;
    }
}
