<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('timezone', 64)->default('Asia/Jakarta')->after('remember_token');
            $table->unsignedTinyInteger('period_start_day')->default(1)->after('timezone');
            $table->string('retro_effects', 16)->default('light')->after('period_start_day');
            $table->boolean('hide_balance')->default(false)->after('retro_effects');
            $table->timestamp('onboarded_at')->nullable()->after('hide_balance');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'timezone',
                'period_start_day',
                'retro_effects',
                'hide_balance',
                'onboarded_at',
            ]);
        });
    }
};
