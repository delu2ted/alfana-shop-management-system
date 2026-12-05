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
    Schema::create('customer_ledger_entries', function (Blueprint $table) {
        $table->id();

        $table->foreignId('customer_id')
            ->constrained()
            ->restrictOnDelete();

        $table->foreignId('sale_id')
            ->nullable()
            ->constrained()
            ->nullOnDelete();

        $table->foreignId('payment_id')
            ->nullable()
            ->constrained()
            ->nullOnDelete();

        $table->string('entry_type');

        $table->decimal('debit', 14, 2)->default(0);

        $table->decimal('credit', 14, 2)->default(0);

        $table->text('description')->nullable();

        $table->timestamp('transaction_date');

        $table->timestamps();

        $table->index(['customer_id', 'transaction_date']);
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_ledger_entries');
    }
};
