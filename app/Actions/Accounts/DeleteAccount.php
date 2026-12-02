<?php

namespace App\Actions\Accounts;

use App\Models\Account;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

final class DeleteAccount
{
    /**
     * @throws ValidationException
     */
    public function handle(Account $account): void
    {
        $hasTransactions = Schema::hasTable('transactions') && DB::table('transactions')
            ->where('workspace_id', $account->workspace_id)
            ->where(function ($query) use ($account): void {
                $query->where('account_id', $account->id)
                    ->orWhere('to_account_id', $account->id);
            })
            ->exists();

        $hasSavingEntries = Schema::hasTable('saving_entries') && DB::table('saving_entries')
            ->where('account_id', $account->id)
            ->exists();

        if ($hasTransactions || $hasSavingEntries) {
            throw ValidationException::withMessages([
                'account' => 'Akun yang sudah memiliki transaksi tidak dapat dihapus. Silakan arsipkan akun ini.',
            ]);
        }

        $account->delete();
    }
}
