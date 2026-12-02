<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;

return new class extends Migration
{
    public function up(): void
    {
        Artisan::call('workspaces:backfill');
    }

    public function down(): void
    {
        // Backfill is idempotent; no destructive rollback required.
    }
};
