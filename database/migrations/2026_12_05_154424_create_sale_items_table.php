<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    Schema::create('sale_items', function (Blueprint $table) {
        $table->id();

        $table->foreignId('sale_id')
            ->constrained()
            ->cascadeOnDelete();

        $table->foreignId('product_id')
            ->constrained()
            ->restrictOnDelete();

        $table->foreignId('product_unit_id')
            ->constrained()
            ->restrictOnDelete();

        $table->decimal('quantity', 14, 3);

        $table->decimal('conversion_factor', 14, 3);

        $table->decimal('base_quantity', 14, 3);

        $table->decimal('unit_selling_price', 14, 2);

        $table->decimal('total_price', 14, 2);

        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sale_items');
    }
};
