<?php

namespace Database\Seeders;

use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Pitch;
use App\Models\Slot;
use App\Models\User;
use App\Services\BookingService;
use App\Services\PaymentService;
use App\Services\SlotGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->create([
            'name' => 'Mona Admin',
            'email' => 'admin@example.com',
            'phone' => '+201200000001',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'timezone' => 'Africa/Cairo',
        ]);

        $owner = User::query()->create([
            'name' => 'Cairo Sports Club',
            'email' => 'owner@example.com',
            'phone' => '+201200000002',
            'password' => Hash::make('password'),
            'role' => 'pitch_owner',
            'timezone' => 'Africa/Cairo',
        ]);

        $player = User::query()->create([
            'name' => 'Omar Player',
            'email' => 'player@example.com',
            'phone' => '+201200000003',
            'password' => Hash::make('password'),
            'role' => 'player',
            'timezone' => 'Africa/Cairo',
        ]);

        $pitches = collect([
            ['name' => 'Nasr City Five-a-side', 'city' => 'Cairo', 'address' => 'Abbas El Akkad, Nasr City', 'surface' => 'artificial_grass', 'price_per_hour_cents' => 32000],
            ['name' => 'Maadi Rooftop Pitch', 'city' => 'Cairo', 'address' => 'Road 9, Maadi', 'surface' => 'futsal_court', 'price_per_hour_cents' => 28000],
            ['name' => 'Dokki Dome', 'city' => 'Giza', 'address' => 'Tahrir St, Dokki', 'surface' => 'artificial_grass', 'price_per_hour_cents' => 35000],
        ])->map(fn (array $attributes) => Pitch::query()->create([
            ...$attributes,
            'owner_id' => $owner->id,
            'description' => 'Floodlit pitch, changing rooms and free parking.',
            'capacity' => 10,
            'currency' => 'EGP',
            'opens_at' => '16:00',
            'closes_at' => '23:00',
            'slot_minutes' => 60,
            'is_active' => true,
        ]));

        $generator = app(SlotGenerator::class);
        $pitches->each(fn (Pitch $pitch) => $generator->generate($pitch, 'Africa/Cairo', 10));

        // A couple of realistic bookings so the demo and the owner dashboard have data.
        $bookings = app(BookingService::class);
        $payments = app(PaymentService::class);

        $firstSlots = Slot::query()->where('pitch_id', $pitches[0]->id)->orderBy('starts_at')->limit(2)->pluck('id')->all();
        $confirmed = $bookings->book($player, $pitches[0], $firstSlots, 'Weekly match with the team');
        $payments->record($confirmed, 'demo-gateway', $confirmed->total_cents, PaymentStatus::Paid, 'seed_ch_001');

        $secondSlot = Slot::query()->where('pitch_id', $pitches[1]->id)->orderBy('starts_at')->value('id');
        $bookings->book($player, $pitches[1], [$secondSlot], null);

        $cancelledSlot = Slot::query()->where('pitch_id', $pitches[2]->id)->orderBy('starts_at')->value('id');
        $cancelled = $bookings->book($player, $pitches[2], [$cancelledSlot], 'Practice session');
        $bookings->cancel($cancelled);

        $this->command?->info('Seeded '.User::query()->count().' users, '.Pitch::query()->count().' pitches, '.Slot::query()->count().' slots, '.Booking::query()->count().' bookings.');
    }
}
