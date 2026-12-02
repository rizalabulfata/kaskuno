<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table): void {
            $table->foreignId('workspace_id')
                ->nullable()
                ->after('id')
                ->constrained('workspaces')
                ->cascadeOnDelete();
            $table->index(['workspace_id', 'archived_at', 'sort_order']);
        });

        Schema::table('categories', function (Blueprint $table): void {
            $table->foreignId('workspace_id')
                ->nullable()
                ->after('id')
                ->constrained('workspaces')
                ->cascadeOnDelete();
            $table->index(['workspace_id', 'type', 'archived_at', 'sort_order']);
        });

        Schema::table('transactions', function (Blueprint $table): void {
            $table->foreignId('workspace_id')
                ->nullable()
                ->after('id')
                ->constrained('workspaces')
                ->cascadeOnDelete();
            $table->index(['workspace_id', 'occurred_on', 'id']);
            $table->index(['workspace_id', 'category_id', 'occurred_on']);
            $table->index(['workspace_id', 'account_id', 'occurred_on']);
        });

        Schema::table('budgets', function (Blueprint $table): void {
            $table->foreignId('workspace_id')
                ->nullable()
                ->after('id')
                ->constrained('workspaces')
                ->cascadeOnDelete();
            $table->index('workspace_id');
        });

        Schema::table('debts', function (Blueprint $table): void {
            $table->foreignId('workspace_id')
                ->nullable()
                ->after('id')
                ->constrained('workspaces')
                ->cascadeOnDelete();
            $table->index(['workspace_id', 'status', 'due_on']);
        });

        Schema::table('saving_goals', function (Blueprint $table): void {
            $table->foreignId('workspace_id')
                ->nullable()
                ->after('id')
                ->constrained('workspaces')
                ->cascadeOnDelete();
            $table->index(['workspace_id', 'status']);
        });

        Schema::table('recurring_rules', function (Blueprint $table): void {
            $table->foreignId('workspace_id')
                ->nullable()
                ->after('id')
                ->constrained('workspaces')
                ->cascadeOnDelete();
            $table->index(['workspace_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::table('recurring_rules', function (Blueprint $table): void {
            $table->dropIndex(['workspace_id', 'is_active']);
            $table->dropConstrainedForeignId('workspace_id');
        });

        Schema::table('saving_goals', function (Blueprint $table): void {
            $table->dropIndex(['workspace_id', 'status']);
            $table->dropConstrainedForeignId('workspace_id');
        });

        Schema::table('debts', function (Blueprint $table): void {
            $table->dropIndex(['workspace_id', 'status', 'due_on']);
            $table->dropConstrainedForeignId('workspace_id');
        });

        Schema::table('budgets', function (Blueprint $table): void {
            $table->dropIndex(['workspace_id']);
            $table->dropConstrainedForeignId('workspace_id');
        });

        Schema::table('transactions', function (Blueprint $table): void {
            $table->dropIndex(['workspace_id', 'account_id', 'occurred_on']);
            $table->dropIndex(['workspace_id', 'category_id', 'occurred_on']);
            $table->dropIndex(['workspace_id', 'occurred_on', 'id']);
            $table->dropConstrainedForeignId('workspace_id');
        });

        Schema::table('categories', function (Blueprint $table): void {
            $table->dropIndex(['workspace_id', 'type', 'archived_at', 'sort_order']);
            $table->dropConstrainedForeignId('workspace_id');
        });

        Schema::table('accounts', function (Blueprint $table): void {
            $table->dropIndex(['workspace_id', 'archived_at', 'sort_order']);
            $table->dropConstrainedForeignId('workspace_id');
        });
    }
};
