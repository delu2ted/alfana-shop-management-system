<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_units', function (Blueprint $table) {
            $table->decimal('selling_price', 14, 2)
                ->nullable()
                ->after('conversion_factor');

            $table->boolean('is_active')
                ->default(true)
                ->after('is_sale_unit');
        });
    }

    public function down(): void
    {
        Schema::table('product_units', function (Blueprint $table) {
            $table->dropColumn(['selling_price', 'is_active']);
        });
    }
};