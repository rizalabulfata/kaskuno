<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('debts', function (Blueprint $table): void {
            $table->string('kind', 32)->default('personal')->after('direction');
            $table->unsignedBigInteger('interest_amount')->default(0)->after('principal');
            $table->unsignedSmallInteger('installment_paid_count')->default(0)->after('installment_count');
            $table->unsignedTinyInteger('installment_day')->nullable()->after('installment_amount');
        });
    }

    public function down(): void
    {
        Schema::table('debts', function (Blueprint $table): void {
            $table->dropColumn([
                'kind',
                'interest_amount',
                'installment_paid_count',
                'installment_day',
            ]);
        });
    }
};
