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
    Schema::create('sale_item_batch_allocations', function (Blueprint $table) {
        $table->id();

        $table->foreignId('sale_item_id')
            ->constrained()
            ->cascadeOnDelete();

        $table->foreignId('stock_batch_id')
            ->constrained()
            ->restrictOnDelete();

        $table->decimal('quantity', 14, 3);

        $table->decimal('unit_cost', 14, 2);

        $table->decimal('total_cost', 14, 2);

        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sale_item_batch_allocations');
    }
};
