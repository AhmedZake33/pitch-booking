<?php

namespace Database\Factories;

use App\Enums\SlotStatus;
use App\Models\Pitch;
use App\Models\Slot;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<Slot>
 */
class SlotFactory extends Factory
{
    protected $model = Slot::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $startsAt = now()->addDay()->startOfHour();

        return [
            'pitch_id' => Pitch::factory(),
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHour(),
            'price_cents' => 30000,
            'status' => SlotStatus::Available,
        ];
    }

    public function startingAt(\DateTimeInterface $startsAt, int $minutes = 60): static
    {
        return $this->state(fn () => [
            'starts_at' => $startsAt,
            'ends_at' => Carbon::instance($startsAt)->addMinutes($minutes),
        ]);
    }

    public function blocked(): static
    {
        return $this->state(fn () => ['status' => SlotStatus::Blocked]);
    }
}
