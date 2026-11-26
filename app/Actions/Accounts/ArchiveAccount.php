<?php

namespace App\Actions\Accounts;

use App\Models\Account;
use Illuminate\Support\Carbon;

final class ArchiveAccount
{
    public function handle(Account $account, bool $archive = true): Account
    {
        $account->archived_at = $archive ? Carbon::now() : null;
        $account->save();

        return $account;
    }
}
