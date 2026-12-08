<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pitches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('address');
            $table->string('city', 80);
            $table->string('surface', 30)->default('artificial_grass');
            $table->unsignedTinyInteger('capacity')->default(10);
            $table->unsignedInteger('price_per_hour_cents');
            $table->char('currency', 3)->default('EGP');
            $table->time('opens_at')->default('08:00');
            $table->time('closes_at')->default('23:00');
            $table->unsignedSmallInteger('slot_minutes')->default(60);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['city', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pitches');
    }
};
