<?php

namespace Database\Factories;

use App\Models\Pitch;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Pitch>
 */
class PitchFactory extends Factory
{
    protected $model = Pitch::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $name = 'Pitch '.fake()->unique()->numerify('###');

        return [
            'owner_id' => User::factory()->pitchOwner(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(5)),
            'description' => fake()->sentence(12),
            'address' => fake()->streetAddress(),
            'city' => fake()->randomElement(['Cairo', 'Giza', 'Alexandria']),
            'surface' => 'artificial_grass',
            'capacity' => 10,
            'price_per_hour_cents' => 30000,
            'currency' => 'EGP',
            'opens_at' => '08:00',
            'closes_at' => '23:00',
            'slot_minutes' => 60,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
