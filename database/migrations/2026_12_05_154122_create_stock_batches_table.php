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
    Schema::create('stock_batches', function (Blueprint $table) {
        $table->id();

        $table->foreignId('product_id')
            ->constrained()
            ->restrictOnDelete();

        $table->foreignId('purchase_item_id')
            ->nullable()
            ->constrained()
            ->nullOnDelete();

        $table->string('batch_number')->nullable();

        $table->date('received_date');

        $table->date('expiry_date')->nullable();

        $table->decimal('initial_quantity', 14, 3);

        $table->decimal('remaining_quantity', 14, 3);

        $table->decimal('unit_cost', 14, 2);

        $table->timestamps();

        $table->index(['product_id', 'expiry_date']);
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_batches');
    }
};
