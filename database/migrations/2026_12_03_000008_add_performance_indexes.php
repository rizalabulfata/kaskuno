<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table): void {
            $table->index(
                ['workspace_id', 'is_scheduled', 'occurred_on', 'type', 'amount'],
                'transactions_ws_sched_date_type_amt_idx',
            );
            $table->index(
                ['workspace_id', 'user_id', 'occurred_on'],
                'transactions_ws_user_date_idx',
            );
            $table->index(
                ['workspace_id', 'amount', 'id'],
                'transactions_ws_amount_id_idx',
            );
        });

        Schema::table('capture_drafts', function (Blueprint $table): void {
            $table->index('transaction_id', 'capture_drafts_transaction_id_idx');
            $table->index(
                ['workspace_id', 'status', 'expires_at'],
                'capture_drafts_ws_status_expires_idx',
            );
        });
    }

    public function down(): void
    {
        Schema::table('capture_drafts', function (Blueprint $table): void {
            $table->dropIndex('capture_drafts_transaction_id_idx');
            $table->dropIndex('capture_drafts_ws_status_expires_idx');
        });

        Schema::table('transactions', function (Blueprint $table): void {
            $table->dropIndex('transactions_ws_sched_date_type_amt_idx');
            $table->dropIndex('transactions_ws_user_date_idx');
            $table->dropIndex('transactions_ws_amount_id_idx');
        });
    }
};
