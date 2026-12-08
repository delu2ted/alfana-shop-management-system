<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sale_items', function (Blueprint $table) {

            $table->decimal('original_unit_selling_price', 14, 2)
                ->nullable()
                ->after('unit_selling_price');

            $table->string('price_adjustment_reason', 500)
                ->nullable()
                ->after('original_unit_selling_price');

            $table->foreignId('price_adjusted_by')
                ->nullable()
                ->after('price_adjustment_reason')
                ->constrained('users')
                ->nullOnDelete();

        });
    }

    public function down(): void
    {
        Schema::table('sale_items', function (Blueprint $table) {

            $table->dropForeign(['price_adjusted_by']);

            $table->dropColumn([
                'original_unit_selling_price',
                'price_adjustment_reason',
                'price_adjusted_by',
            ]);

        });
    }
};