<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inbound_messages', function (Blueprint $table): void {
            $table->id();
            $table->string('provider', 32);
            $table->string('provider_message_id', 128);
            $table->foreignId('identity_id')->nullable()->constrained('channel_identities')->nullOnDelete();
            $table->string('external_chat_id', 128);
            $table->string('type', 32);
            $table->json('payload');
            $table->string('status', 32)->default('received');
            $table->text('error')->nullable();
            $table->timestamp('received_at');
            $table->timestamp('processed_at')->nullable();

            $table->unique(['provider', 'provider_message_id']);
            $table->index(['status', 'received_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inbound_messages');
    }
};
