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
    Schema::create('purchases', function (Blueprint $table) {
        $table->id();

        $table->string('purchase_number')->unique();

        $table->foreignId('supplier_id')
            ->nullable()
            ->constrained()
            ->nullOnDelete();

        $table->date('purchase_date');

        $table->decimal('total_amount', 14, 2)->default(0);

        $table->string('payment_method')->nullable();

        $table->text('notes')->nullable();

        $table->timestamps();

        $table->index('purchase_date');
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchases');
    }
};
