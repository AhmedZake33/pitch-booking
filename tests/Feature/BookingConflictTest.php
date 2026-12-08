<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Exceptions\BookingConflictException;
use App\Exceptions\InvalidBookingException;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Services\BookingService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesBookablePitches;
use Tests\TestCase;

class BookingConflictTest extends TestCase
{
    use CreatesBookablePitches;
    use RefreshDatabase;

    public function test_the_same_slot_cannot_be_booked_twice(): void
    {
        ['pitch' => $pitch, 'slots' => $slots] = $this->pitchWithSlots(1);
        $service = app(BookingService::class);

        $service->book($this->player(), $pitch, [$slots[0]->id]);

        $this->expectException(BookingConflictException::class);

        $service->book($this->player(), $pitch, [$slots[0]->id]);
    }

    public function test_the_database_rejects_a_second_row_for_the_same_slot(): void
    {
        ['pitch' => $pitch, 'slots' => $slots] = $this->pitchWithSlots(1);
        $service = app(BookingService::class);

        $first = $service->book($this->player(), $pitch, [$slots[0]->id]);
        $second = Booking::factory()->create(['pitch_id' => $pitch->id, 'user_id' => $this->player()->id]);

        // No application check here on purpose: the unique index on booking_slots.slot_id
        // is what has to stop this, not the service.
        $this->expectException(QueryException::class);

        BookingSlot::query()->create([
            'booking_id' => $second->id,
            'slot_id' => $slots[0]->id,
            'price_cents' => 30000,
        ]);
    }

    public function test_the_api_answers_409_when_a_slot_is_taken(): void
    {
        ['pitch' => $pitch, 'slots' => $slots] = $this->pitchWithSlots(1);
        $player = $this->player();
        app(BookingService::class)->book($player, $pitch, [$slots[0]->id]);

        $this->actingAs($player, 'sanctum')
            ->postJson(route('api.bookings.store'), [
                'pitch_id' => $pitch->id,
                'slots' => [$slots[0]->id],
            ])
            ->assertStatus(409);
    }

    public function test_cancelling_frees_the_slot_for_someone_else(): void
    {
        ['pitch' => $pitch, 'slots' => $slots] = $this->pitchWithSlots(1);
        $service = app(BookingService::class);

        $booking = $service->book($this->player(), $pitch, [$slots[0]->id]);
        $service->cancel($booking);

        $this->assertSame(BookingStatus::Cancelled, $booking->refresh()->status);
        $this->assertDatabaseCount('booking_slots', 0);
        $this->assertNotEmpty($booking->slot_snapshot, 'The cancelled booking keeps a record of what it held.');

        $rebooked = $service->book($this->player(), $pitch, [$slots[0]->id]);

        $this->assertNotSame($booking->id, $rebooked->id);
        $this->assertSame(BookingStatus::Pending, $rebooked->status);
    }

    public function test_a_cancelled_booking_cannot_be_cancelled_again(): void
    {
        ['pitch' => $pitch, 'slots' => $slots] = $this->pitchWithSlots(1);
        $service = app(BookingService::class);

        $booking = $service->book($this->player(), $pitch, [$slots[0]->id]);
        $service->cancel($booking);

        $this->expectException(InvalidBookingException::class);

        $service->cancel($booking->refresh());
    }

    public function test_unpaid_bookings_release_their_slot_when_the_hold_expires(): void
    {
        ['pitch' => $pitch, 'slots' => $slots] = $this->pitchWithSlots(1);
        $service = app(BookingService::class);

        $booking = $service->book($this->player(), $pitch, [$slots[0]->id]);
        $booking->update(['expires_at' => now()->subMinute()]);

        $this->artisan('bookings:expire')->assertSuccessful();

        $this->assertSame(BookingStatus::Expired, $booking->refresh()->status);
        $this->assertDatabaseCount('booking_slots', 0);

        $service->book($this->player(), $pitch, [$slots[0]->id]);
        $this->assertSame(2, Booking::query()->count());
    }
}
