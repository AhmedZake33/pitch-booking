<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('slot_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('price_cents');
            $table->timestamps();

            // The anti-double-booking guarantee lives here, not in application code:
            // a slot can only ever appear once in this table.
            $table->unique('slot_id');
            $table->unique(['booking_id', 'slot_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_slots');
    }
};
