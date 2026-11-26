<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('account_id')->constrained('accounts')->restrictOnDelete();
            $table->foreignId('to_account_id')->nullable()->constrained('accounts')->restrictOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->restrictOnDelete();
            $table->string('type', 16);
            $table->unsignedBigInteger('amount');
            $table->date('occurred_on');
            $table->string('note', 255)->nullable();
            $table->unsignedBigInteger('debt_id')->nullable();
            $table->unsignedBigInteger('recurring_rule_id')->nullable();
            $table->boolean('is_scheduled')->default(false);
            $table->string('idempotency_key', 64)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'occurred_on', 'id']);
            $table->index(['user_id', 'category_id', 'occurred_on']);
            $table->index(['user_id', 'account_id', 'occurred_on']);
            $table->index('debt_id');
            $table->unique(['user_id', 'idempotency_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
