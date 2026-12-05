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
    Schema::create('sales', function (Blueprint $table) {
        $table->id();

        $table->string('sale_number')->unique();

        $table->foreignId('customer_id')
            ->nullable()
            ->constrained()
            ->nullOnDelete();

        $table->timestamp('sold_at');

        $table->decimal('subtotal', 14, 2)->default(0);

        $table->decimal('discount', 14, 2)->default(0);

        $table->decimal('total_amount', 14, 2)->default(0);

        $table->string('status')->default('completed');

        $table->text('notes')->nullable();

        $table->timestamps();

        $table->index('sold_at');
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
