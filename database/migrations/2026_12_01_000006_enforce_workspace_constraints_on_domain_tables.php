<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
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

    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table): void {
            $table->dropUnique(['user_id', 'type', 'name']);
        });

        Schema::table('budgets', function (Blueprint $table): void {
            $table->dropUnique(['user_id', 'category_id']);
        });

        foreach (self::DOMAIN_TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropForeign(['user_id']);
            });

            Schema::table($tableName, function (Blueprint $table): void {
                $table->unsignedBigInteger('workspace_id')->nullable(false)->change();
                $table->unsignedBigInteger('user_id')->nullable()->change();
                $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            });
        }

        Schema::table('categories', function (Blueprint $table): void {
            $table->unique(['workspace_id', 'type', 'name']);
        });

        Schema::table('budgets', function (Blueprint $table): void {
            $table->unique(['workspace_id', 'category_id']);
        });
    }

    public function down(): void
    {
        Schema::table('budgets', function (Blueprint $table): void {
            $table->dropUnique(['workspace_id', 'category_id']);
        });

        Schema::table('categories', function (Blueprint $table): void {
            $table->dropUnique(['workspace_id', 'type', 'name']);
        });

        foreach (self::DOMAIN_TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropForeign(['user_id']);
            });

            Schema::table($tableName, function (Blueprint $table): void {
                $table->unsignedBigInteger('workspace_id')->nullable()->change();
                $table->unsignedBigInteger('user_id')->nullable(false)->change();
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            });
        }

        Schema::table('categories', function (Blueprint $table): void {
            $table->unique(['user_id', 'type', 'name']);
        });

        Schema::table('budgets', function (Blueprint $table): void {
            $table->unique(['user_id', 'category_id']);
        });
    }
};
