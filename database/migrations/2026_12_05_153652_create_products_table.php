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
    Schema::create('products', function (Blueprint $table) {
        $table->id();

        $table->foreignId('category_id')
            ->nullable()
            ->constrained()
            ->nullOnDelete();

        $table->string('sku')->nullable()->unique();
        $table->string('barcode')->nullable()->unique();

        $table->string('name');
        $table->text('description')->nullable();

        $table->boolean('track_expiry')->default(false);

        $table->decimal('low_stock_threshold', 14, 3)
            ->default(0);

        $table->decimal('current_selling_price', 14, 2)
            ->default(0);

        $table->boolean('is_active')->default(true);

        $table->timestamps();

        $table->index('name');
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
