<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();

            // Administrator who performed the action
            $table->foreignId('user_id')
                ->constrained()
                ->restrictOnDelete();

            // Type of activity
            $table->string('action');

            // Description of what happened
            $table->text('description')->nullable();

            // Related record, such as a sale or product
            $table->nullableMorphs('subject');

            // Additional information about the activity
            $table->json('properties')->nullable();

            // Request information
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();

            $table->timestamps();

            $table->index('action');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};