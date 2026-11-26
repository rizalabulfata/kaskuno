<?php

namespace App\Actions\Accounts;

use App\Enums\AccountType;
use App\Models\Account;
use Illuminate\Support\Facades\DB;

final class UpdateAccount
{
    /**
     * @param  array{
     *     name?: string,
     *     type?: AccountType|string,
     *     icon?: string,
     *     color?: string,
     *     initial_balance?: int,
     *     include_in_total?: bool,
     *     sort_order?: int,
     * }  $data
     */
    public function handle(Account $account, array $data): Account
    {
        return DB::transaction(function () use ($account, $data): Account {
            /** @var Account $locked */
            $locked = Account::query()->whereKey($account->id)->lockForUpdate()->firstOrFail();

            if (array_key_exists('initial_balance', $data)) {
                $delta = $data['initial_balance'] - $locked->initial_balance;
                $locked->initial_balance = $data['initial_balance'];
                $locked->balance += $delta;
            }

            if (array_key_exists('name', $data)) {
                $locked->name = $data['name'];
            }

            if (array_key_exists('type', $data)) {
                $locked->type = $data['type'] instanceof AccountType
                    ? $data['type']
                    : AccountType::from($data['type']);
            }

            if (array_key_exists('icon', $data)) {
                $locked->icon = $data['icon'];
            }

            if (array_key_exists('color', $data)) {
                $locked->color = $data['color'];
            }

            if (array_key_exists('include_in_total', $data)) {
                $locked->include_in_total = $data['include_in_total'];
            }

            if (array_key_exists('sort_order', $data)) {
                $locked->sort_order = $data['sort_order'];
            }

            $locked->save();

            return $locked;
        });
    }
}
