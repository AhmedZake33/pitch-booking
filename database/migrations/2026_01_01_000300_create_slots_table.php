<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pitch_id')->constrained()->cascadeOnDelete();
            // Both timestamps are UTC. Rendering in the user's timezone happens at the edges.
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedInteger('price_cents');
            $table->string('status', 20)->default('available');
            $table->timestamps();

            // One slot per pitch per start time: the grid cannot be duplicated by a bad seeder or a race.
            $table->unique(['pitch_id', 'starts_at']);
            $table->index(['pitch_id', 'starts_at', 'ends_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slots');
    }
};
