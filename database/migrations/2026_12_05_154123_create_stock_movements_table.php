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
    Schema::create('stock_movements', function (Blueprint $table) {
        $table->id();

        $table->foreignId('product_id')
            ->constrained()
            ->restrictOnDelete();

        $table->foreignId('stock_batch_id')
            ->nullable()
            ->constrained()
            ->nullOnDelete();

        $table->string('movement_type');

        $table->decimal('quantity', 14, 3);

        $table->decimal('unit_cost', 14, 2)->nullable();

        $table->string('reference_type')->nullable();

        $table->unsignedBigInteger('reference_id')->nullable();

        $table->text('notes')->nullable();

        $table->timestamp('movement_date');

        $table->timestamps();

        $table->index(['reference_type', 'reference_id']);
        $table->index('movement_date');
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
