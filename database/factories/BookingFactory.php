<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Pitch;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    protected $model = Booking::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'reference' => 'PB-'.Str::upper(Str::random(8)),
            'user_id' => User::factory(),
            'pitch_id' => Pitch::factory(),
            'status' => BookingStatus::Pending,
            'total_cents' => 30000,
            'currency' => 'EGP',
            'booked_at' => now(),
            'expires_at' => now()->addMinutes(Booking::HOLD_MINUTES),
        ];
    }

    public function confirmed(): static
    {
        return $this->state(fn () => ['status' => BookingStatus::Confirmed, 'expires_at' => null]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => ['status' => BookingStatus::Cancelled, 'cancelled_at' => now()]);
    }

    public function expired(): static
    {
        return $this->state(fn () => ['status' => BookingStatus::Expired, 'expires_at' => now()->subHour()]);
    }
}
