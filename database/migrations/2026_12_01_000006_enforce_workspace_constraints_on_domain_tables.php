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
        // Drop user_id FKs before dropping user_id-prefixed unique indexes (required by MySQL/InnoDB).
        foreach (self::DOMAIN_TABLES as $tableName) {
            if (Schema::hasIndex($tableName, "{$tableName}_user_id_foreign", 'foreign') || $this->hasForeignKey($tableName, 'user_id')) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->dropForeign(['user_id']);
                });
            }
        }

        if (Schema::hasIndex('categories', 'categories_user_id_type_name_unique')) {
            Schema::table('categories', function (Blueprint $table): void {
                $table->dropUnique(['user_id', 'type', 'name']);
            });
        }

        if (Schema::hasIndex('budgets', 'budgets_user_id_category_id_unique')) {
            Schema::table('budgets', function (Blueprint $table): void {
                $table->dropUnique(['user_id', 'category_id']);
            });
        }

        foreach (self::DOMAIN_TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->unsignedBigInteger('workspace_id')->nullable(false)->change();
                $table->unsignedBigInteger('user_id')->nullable()->change();
                $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            });
        }

        if (! Schema::hasIndex('categories', 'categories_workspace_id_type_name_unique')) {
            Schema::table('categories', function (Blueprint $table): void {
                $table->unique(['workspace_id', 'type', 'name']);
            });
        }

        if (! Schema::hasIndex('budgets', 'budgets_workspace_id_category_id_unique')) {
            Schema::table('budgets', function (Blueprint $table): void {
                $table->unique(['workspace_id', 'category_id']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasIndex('budgets', 'budgets_workspace_id_category_id_unique')) {
            Schema::table('budgets', function (Blueprint $table): void {
                $table->dropUnique(['workspace_id', 'category_id']);
            });
        }

        if (Schema::hasIndex('categories', 'categories_workspace_id_type_name_unique')) {
            Schema::table('categories', function (Blueprint $table): void {
                $table->dropUnique(['workspace_id', 'type', 'name']);
            });
        }

        foreach (self::DOMAIN_TABLES as $tableName) {
            if ($this->hasForeignKey($tableName, 'user_id')) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->dropForeign(['user_id']);
                });
            }

            Schema::table($tableName, function (Blueprint $table): void {
                $table->unsignedBigInteger('workspace_id')->nullable()->change();
                $table->unsignedBigInteger('user_id')->nullable(false)->change();
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            });
        }

        if (! Schema::hasIndex('categories', 'categories_user_id_type_name_unique')) {
            Schema::table('categories', function (Blueprint $table): void {
                $table->unique(['user_id', 'type', 'name']);
            });
        }

        if (! Schema::hasIndex('budgets', 'budgets_user_id_category_id_unique')) {
            Schema::table('budgets', function (Blueprint $table): void {
                $table->unique(['user_id', 'category_id']);
            });
        }
    }

    private function hasForeignKey(string $tableName, string $column): bool
    {
        foreach (Schema::getForeignKeys($tableName) as $fk) {
            if (in_array($column, $fk['columns'], true)) {
                return true;
            }
        }

        return false;
    }
};
