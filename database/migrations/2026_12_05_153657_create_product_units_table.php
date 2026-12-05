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
    Schema::create('product_units', function (Blueprint $table) {
        $table->id();

        $table->foreignId('product_id')
            ->constrained()
            ->cascadeOnDelete();

        $table->string('unit_name');

        // Number of base units represented by this unit.
        $table->decimal('conversion_factor', 14, 3);

        $table->boolean('is_base_unit')->default(false);

        $table->boolean('is_purchase_unit')->default(false);

        $table->boolean('is_sale_unit')->default(false);

        $table->timestamps();

        $table->unique(['product_id', 'unit_name']);
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_units');
    }
};
