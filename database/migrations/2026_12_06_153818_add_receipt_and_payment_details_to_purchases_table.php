<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            $table->string('wholesaler_name')->nullable();
            $table->string('receipt_number')->nullable();

            $table->decimal('receipt_amount', 14, 2)->nullable();

            $table->decimal('actual_amount_paid', 14, 2)
                ->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            $table->dropColumn([
                'wholesaler_name',
                'receipt_number',
                'receipt_amount',
                'actual_amount_paid',
            ]);
        });
    }
};