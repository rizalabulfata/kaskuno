<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saving_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('saving_goal_id')->constrained('saving_goals')->cascadeOnDelete();
            $table->foreignId('account_id')->nullable()->constrained('accounts')->restrictOnDelete();
            $table->string('type', 16);
            $table->unsignedBigInteger('amount');
            $table->date('occurred_on');
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->index(['saving_goal_id', 'occurred_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saving_entries');
    }
};
