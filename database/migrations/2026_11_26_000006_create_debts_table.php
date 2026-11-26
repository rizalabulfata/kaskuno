<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('debts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('direction', 16);
            $table->string('counterparty', 100);
            $table->unsignedBigInteger('principal');
            $table->unsignedBigInteger('remaining');
            $table->date('started_on');
            $table->date('due_on')->nullable();
            $table->unsignedSmallInteger('installment_count')->nullable();
            $table->unsignedBigInteger('installment_amount')->nullable();
            $table->string('note', 255)->nullable();
            $table->string('status', 16)->default('active');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status', 'due_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('debts');
    }
};
