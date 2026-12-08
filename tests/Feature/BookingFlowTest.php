<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Slot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesBookablePitches;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use CreatesBookablePitches;
    use RefreshDatabase;

    public function test_a_player_books_a_slot_from_the_web_app(): void
    {
        ['pitch' => $pitch, 'slots' => $slots] = $this->pitchWithSlots(2);
        $player = $this->player();

        $response = $this->actingAs($player)->post(route('bookings.store'), [
            'pitch_id' => $pitch->id,
            'slots' => [$slots[0]->id],
            'notes' => 'Match with friends',
        ]);

        $response->assertRedirect(route('bookings.index'));
        $response->assertSessionHasNoErrors();

        $booking = Booking::query()->sole();

        $this->assertSame($player->id, $booking->user_id);
        $this->assertSame($pitch->id, $booking->pitch_id);
        $this->assertSame(30000, $booking->total_cents);
        $this->assertMatchesRegularExpression('/^PB-[A-Z0-9]{8}$/', $booking->reference);
        $this->assertDatabaseHas('booking_slots', ['booking_id' => $booking->id, 'slot_id' => $slots[0]->id]);
    }

    public function test_the_total_is_the_sum_of_the_selected_slots(): void
    {
        ['pitch' => $pitch, 'slots' => $slots] = $this->pitchWithSlots(3, priceCents: 32500);

        $this->actingAs($this->player())->post(route('bookings.store'), [
            'pitch_id' => $pitch->id,
            'slots' => [$slots[0]->id, $slots[1]->id],
        ])->assertSessionHasNoErrors();

        $this->assertSame(65000, Booking::query()->sole()->total_cents);
    }

    public function test_a_booking_needs_at_least_one_slot(): void
    {
        ['pitch' => $pitch] = $this->pitchWithSlots(1);

        $this->actingAs($this->player())->post(route('bookings.store'), [
            'pitch_id' => $pitch->id,
            'slots' => [],
        ])->assertSessionHasErrors('slots');
    }

    public function test_a_past_slot_cannot_be_booked(): void
    {
        ['pitch' => $pitch] = $this->pitchWithSlots(1);
        $pastSlot = Slot::factory()->create([
            'pitch_id' => $pitch->id,
            'starts_at' => now()->subHours(2),
            'ends_at' => now()->subHour(),
        ]);

        $this->actingAs($this->player())->post(route('bookings.store'), [
            'pitch_id' => $pitch->id,
            'slots' => [$pastSlot->id],
        ])->assertSessionHasErrors('slots');

        $this->assertSame(0, Booking::query()->count());
    }

    public function test_a_blocked_slot_cannot_be_booked(): void
    {
        ['pitch' => $pitch] = $this->pitchWithSlots(1);
        $blocked = Slot::factory()->blocked()->create([
            'pitch_id' => $pitch->id,
            'starts_at' => now()->addDays(3),
            'ends_at' => now()->addDays(3)->addHour(),
        ]);

        $this->actingAs($this->player())->post(route('bookings.store'), [
            'pitch_id' => $pitch->id,
            'slots' => [$blocked->id],
        ])->assertSessionHasErrors('slots');

        $this->assertSame(0, Booking::query()->count());
    }

    public function test_slots_belonging_to_another_pitch_are_rejected(): void
    {
        ['pitch' => $pitch] = $this->pitchWithSlots(1);
        ['slots' => $otherSlots] = $this->pitchWithSlots(1);

        $this->actingAs($this->player())->post(route('bookings.store'), [
            'pitch_id' => $pitch->id,
            'slots' => [$otherSlots[0]->id],
        ])->assertSessionHasErrors('slots');

        $this->assertSame(0, Booking::query()->count());
    }

    public function test_a_pitch_that_is_not_active_takes_no_bookings(): void
    {
        ['pitch' => $pitch, 'slots' => $slots] = $this->pitchWithSlots(1);
        $pitch->update(['is_active' => false]);

        $this->actingAs($this->player())->post(route('bookings.store'), [
            'pitch_id' => $pitch->id,
            'slots' => [$slots[0]->id],
        ])->assertSessionHasErrors('slots');

        $this->assertSame(0, Booking::query()->count());
    }
}
