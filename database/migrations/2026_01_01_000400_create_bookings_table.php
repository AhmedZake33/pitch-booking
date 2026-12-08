<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 24)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pitch_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('pending');
            $table->unsignedInteger('total_cents');
            $table->char('currency', 3)->default('EGP');
            $table->string('notes', 500)->nullable();
            $table->timestamp('booked_at');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            // Filled when a booking is cancelled: keeps what was booked after the
            // slot links are released so the slot can be sold again.
            $table->json('slot_snapshot')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['pitch_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
