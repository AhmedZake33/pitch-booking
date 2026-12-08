<?php

namespace Tests\Feature;

use App\Models\Pitch;
use App\Models\Slot;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreatesBookablePitches;
use Tests\TestCase;

class AvailabilityTest extends TestCase
{
    use CreatesBookablePitches;
    use RefreshDatabase;

    public function test_booked_slots_are_marked_as_not_bookable(): void
    {
        ['pitch' => $pitch, 'slots' => $slots] = $this->pitchWithSlots(2);
        app(BookingService::class)->book($this->player(), $pitch, [$slots[0]->id]);

        $response = $this->getJson(route('api.pitches.availability', [
            'pitch' => $pitch->slug,
            'date' => $slots[0]->starts_at->format('Y-m-d'),
            'timezone' => 'UTC',
        ]))->assertOk();

        $byId = collect($response->json('data'))->keyBy('id');

        $this->assertFalse($byId[$slots[0]->id]['is_bookable']);
        $this->assertTrue($byId[$slots[0]->id]['is_booked']);
        $this->assertTrue($byId[$slots[1]->id]['is_bookable']);
    }

    public function test_slots_are_stored_in_utc_and_rendered_in_the_viewers_timezone(): void
    {
        $pitch = Pitch::factory()->create();
        Slot::factory()->startingAt(Carbon::parse('2030-01-01 14:00:00', 'UTC'))->create(['pitch_id' => $pitch->id]);

        $cairo = $this->getJson(route('api.pitches.availability', [
            'pitch' => $pitch->slug,
            'date' => '2030-01-01',
            'timezone' => 'Africa/Cairo',
        ]))->assertOk()->json('data');

        $this->assertSame('2030-01-01T14:00:00+00:00', $cairo[0]['starts_at']);
        $this->assertSame('16:00', $cairo[0]['starts_at_local']);
        $this->assertSame('2030-01-01', $cairo[0]['date_local']);

        $utc = $this->getJson(route('api.pitches.availability', [
            'pitch' => $pitch->slug,
            'date' => '2030-01-01',
            'timezone' => 'UTC',
        ]))->assertOk()->json('data');

        $this->assertSame('14:00', $utc[0]['starts_at_local']);
    }

    public function test_a_bad_timezone_is_rejected(): void
    {
        $pitch = Pitch::factory()->create();

        $this->getJson(route('api.pitches.availability', ['pitch' => $pitch->slug, 'timezone' => 'Mars/Olympus']))
            ->assertStatus(422);
    }

    public function test_a_cancelled_booking_puts_its_slot_back_on_the_board(): void
    {
        ['pitch' => $pitch, 'slots' => $slots] = $this->pitchWithSlots(1);
        $service = app(BookingService::class);

        $booking = $service->book($this->player(), $pitch, [$slots[0]->id]);
        $service->cancel($booking);

        $data = $this->getJson(route('api.pitches.availability', [
            'pitch' => $pitch->slug,
            'date' => $slots[0]->starts_at->format('Y-m-d'),
            'timezone' => 'UTC',
        ]))->assertOk()->json('data');

        $this->assertTrue($data[0]['is_bookable']);
    }
}
