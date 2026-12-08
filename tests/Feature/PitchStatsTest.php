<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Pitch;
use App\Models\Slot;
use App\Services\PitchStats;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesBookablePitches;
use Tests\TestCase;

class PitchStatsTest extends TestCase
{
    use CreatesBookablePitches;
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /** Book a slot without going through the "is it in the past" guard. */
    private function bookSlot(Pitch $pitch, Slot $slot, string $status = 'confirmed'): Booking
    {
        $booking = Booking::factory()->create([
            'user_id' => $this->player()->id,
            'pitch_id' => $pitch->id,
            'status' => $status,
            'total_cents' => $slot->price_cents,
        ]);

        BookingSlot::factory()->create([
            'booking_id' => $booking->id,
            'slot_id' => $slot->id,
            'price_cents' => $slot->price_cents,
        ]);

        return $booking;
    }

    public function test_day_buckets_follow_the_owners_timezone_not_utc(): void
    {
        Carbon::setTestNow(Carbon::parse('2030-01-15 12:00:00', 'Africa/Cairo'));

        $pitch = Pitch::factory()->create(['owner_id' => $this->owner()->id]);
        $lateNight = Slot::factory()->startingAt(Carbon::parse('2030-01-14 21:30:00', 'UTC'))->create([
            'pitch_id' => $pitch->id, 'price_cents' => 10000,
        ]);
        $afterMidnight = Slot::factory()->startingAt(Carbon::parse('2030-01-14 22:30:00', 'UTC'))->create([
            'pitch_id' => $pitch->id, 'price_cents' => 20000,
        ]);

        $this->bookSlot($pitch, $lateNight);
        $this->bookSlot($pitch, $afterMidnight);

        $days = app(PitchStats::class)->daily($pitch, 'Africa/Cairo', 2);

        // 21:30 UTC is 23:30 in Cairo, 22:30 UTC is 00:30 the next day in Cairo.
        $this->assertSame('2030-01-14', $days[0]['period']);
        $this->assertSame(1, $days[0]['booked_slots']);
        $this->assertSame(10000, $days[0]['revenue_cents']);

        $this->assertSame('2030-01-15', $days[1]['period']);
        $this->assertSame(1, $days[1]['booked_slots']);
        $this->assertSame(20000, $days[1]['revenue_cents']);
    }

    public function test_a_multi_slot_booking_counts_once_but_every_slot_counts_its_price(): void
    {
        Carbon::setTestNow(Carbon::parse('2030-01-15 12:00:00', 'Africa/Cairo'));

        $pitch = Pitch::factory()->create(['owner_id' => $this->owner()->id]);
        $first = Slot::factory()->startingAt(Carbon::parse('2030-01-15 18:00:00', 'UTC'))->create(['pitch_id' => $pitch->id, 'price_cents' => 30000]);
        $second = Slot::factory()->startingAt(Carbon::parse('2030-01-15 19:00:00', 'UTC'))->create(['pitch_id' => $pitch->id, 'price_cents' => 35000]);

        $booking = Booking::factory()->create([
            'user_id' => $this->player()->id,
            'pitch_id' => $pitch->id,
            'status' => 'pending',
            'total_cents' => 65000,
        ]);
        BookingSlot::factory()->create(['booking_id' => $booking->id, 'slot_id' => $first->id, 'price_cents' => 30000]);
        BookingSlot::factory()->create(['booking_id' => $booking->id, 'slot_id' => $second->id, 'price_cents' => 35000]);

        $today = app(PitchStats::class)->daily($pitch, 'Africa/Cairo', 1)[0];

        $this->assertSame(1, $today['bookings']);
        $this->assertSame(2, $today['booked_slots']);
        $this->assertSame(65000, $today['revenue_cents']);
    }

    public function test_cancelled_and_expired_bookings_do_not_count(): void
    {
        Carbon::setTestNow(Carbon::parse('2030-01-15 12:00:00', 'Africa/Cairo'));

        $pitch = Pitch::factory()->create(['owner_id' => $this->owner()->id]);

        foreach (['cancelled', 'expired'] as $index => $status) {
            $slot = Slot::factory()->startingAt(Carbon::parse('2030-01-15 18:00:00', 'UTC')->addHours($index))->create(['pitch_id' => $pitch->id]);
            $this->bookSlot($pitch, $slot, $status);
        }

        $today = app(PitchStats::class)->daily($pitch, 'Africa/Cairo', 1)[0];

        $this->assertSame(0, $today['bookings']);
        $this->assertSame(0, $today['revenue_cents']);
        $this->assertSame(0, $today['booked_slots']);
    }

    public function test_occupancy_ignores_blocked_slots(): void
    {
        Carbon::setTestNow(Carbon::parse('2030-01-15 12:00:00', 'Africa/Cairo'));

        $pitch = Pitch::factory()->create(['owner_id' => $this->owner()->id]);

        $booked = Slot::factory()->startingAt(Carbon::parse('2030-01-15 18:00:00', 'UTC'))->create(['pitch_id' => $pitch->id]);
        Slot::factory()->startingAt(Carbon::parse('2030-01-15 19:00:00', 'UTC'))->create(['pitch_id' => $pitch->id]);
        Slot::factory()->blocked()->startingAt(Carbon::parse('2030-01-15 16:00:00', 'UTC'))->create(['pitch_id' => $pitch->id]);
        Slot::factory()->blocked()->startingAt(Carbon::parse('2030-01-15 17:00:00', 'UTC'))->create(['pitch_id' => $pitch->id]);

        $this->bookSlot($pitch, $booked);

        $today = app(PitchStats::class)->daily($pitch, 'Africa/Cairo', 1)[0];

        $this->assertSame(4, $today['total_slots']);
        $this->assertSame(2, $today['blocked_slots']);
        $this->assertSame(0.5, $today['occupancy']);
    }

    public function test_compare_puts_the_current_period_next_to_the_previous_one(): void
    {
        Carbon::setTestNow(Carbon::parse('2030-01-15 12:00:00', 'Africa/Cairo'));

        $pitch = Pitch::factory()->create(['owner_id' => $this->owner()->id]);

        $yesterday = Slot::factory()->startingAt(Carbon::parse('2030-01-14 18:00:00', 'UTC'))->create(['pitch_id' => $pitch->id, 'price_cents' => 10000]);
        $today = Slot::factory()->startingAt(Carbon::parse('2030-01-15 18:00:00', 'UTC'))->create(['pitch_id' => $pitch->id, 'price_cents' => 15000]);

        $this->bookSlot($pitch, $yesterday);
        $this->bookSlot($pitch, $today);

        $comparison = app(PitchStats::class)->compare($pitch, 'day', 'Africa/Cairo');

        $this->assertSame(15000, $comparison['current']['revenue_cents']);
        $this->assertSame(10000, $comparison['previous']['revenue_cents']);
        $this->assertSame(50.0, $comparison['change']['revenue_cents']);
        $this->assertSame(0.0, $comparison['change']['bookings']);
    }

    public function test_the_owner_overview_only_covers_that_owners_pitches(): void
    {
        Carbon::setTestNow(Carbon::parse('2030-01-15 12:00:00', 'Africa/Cairo'));

        $owner = $this->owner();
        $mine = Pitch::factory()->create(['owner_id' => $owner->id, 'name' => 'My Pitch']);
        Pitch::factory()->create(['owner_id' => $this->owner()->id, 'name' => 'Someone Else']);

        $overview = app(PitchStats::class)->overview($owner->pitches()->get(), 'month', $owner->timezone);

        $this->assertCount(1, $overview['pitches']);
        $this->assertSame('My Pitch', $overview['pitches'][0]['pitch']['name']);
        $this->assertSame('month', $overview['period']);
        $this->assertCount(6, $overview['trend']);
    }

    public function test_the_stats_api_is_for_owners_only(): void
    {
        $player = $this->player();
        Sanctum::actingAs($player);
        $this->getJson(route('api.owner.stats'))->assertForbidden();

        $owner = $this->owner();
        Pitch::factory()->create(['owner_id' => $owner->id]);

        Sanctum::actingAs($owner);
        $this->getJson(route('api.owner.stats', ['period' => 'day']))
            ->assertOk()
            ->assertJsonPath('period', 'day')
            ->assertJsonStructure(['pitches' => [['pitch', 'current', 'previous', 'change']], 'totals', 'trend']);
    }

    public function test_the_owner_stats_page_is_behind_the_role_middleware(): void
    {
        $this->actingAs($this->player())->get(route('owner.stats'))->assertForbidden();
        $this->actingAs($this->owner())->get(route('owner.stats'))->assertOk();
    }
}
