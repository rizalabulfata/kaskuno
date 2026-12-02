<?php

namespace App\Actions\Accounts;

use App\Enums\AccountType;
use App\Models\Account;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;

final class CreateAccount
{
    /**
     * @param  array{
     *     name: string,
     *     type: AccountType|string,
     *     icon?: string,
     *     color?: string,
     *     initial_balance?: int,
     *     include_in_total?: bool,
     *     sort_order?: int,
     * }  $data
     */
    public function handle(User $actor, Workspace $workspace, array $data): Account
    {
        return DB::transaction(function () use ($actor, $workspace, $data): Account {
            $initialBalance = $data['initial_balance'] ?? 0;

            return Account::query()->create([
                'workspace_id' => $workspace->id,
                'user_id' => $actor->id,
                'name' => $data['name'],
                'type' => $data['type'],
                'icon' => $data['icon'] ?? 'wallet',
                'color' => $data['color'] ?? '#2F7F79',
                'initial_balance' => $initialBalance,
                'balance' => $initialBalance,
                'include_in_total' => $data['include_in_total'] ?? true,
                'sort_order' => $data['sort_order'] ?? 0,
            ]);
        });
    }
}
