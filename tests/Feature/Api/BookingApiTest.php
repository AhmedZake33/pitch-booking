<?php

namespace Tests\Feature\Api;

use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesBookablePitches;
use Tests\TestCase;

class BookingApiTest extends TestCase
{
    use CreatesBookablePitches;
    use RefreshDatabase;

    public function test_the_api_requires_a_token_to_book(): void
    {
        ['pitch' => $pitch, 'slots' => $slots] = $this->pitchWithSlots(1);

        $this->postJson(route('api.bookings.store'), [
            'pitch_id' => $pitch->id,
            'slots' => [$slots[0]->id],
        ])->assertUnauthorized();
    }

    public function test_a_token_holder_books_a_slot(): void
    {
        ['pitch' => $pitch, 'slots' => $slots] = $this->pitchWithSlots(2, priceCents: 40000);
        $player = $this->player();
        Sanctum::actingAs($player);

        $response = $this->postJson(route('api.bookings.store'), [
            'pitch_id' => $pitch->id,
            'slots' => [$slots[0]->id, $slots[1]->id],
        ])->assertCreated();

        $response->assertJsonPath('data.total.cents', 80000);
        $response->assertJsonPath('data.status', 'pending');
        $response->assertJsonCount(2, 'data.slots');
        $this->assertStringStartsWith('PB-', $response->json('data.reference'));
    }

    public function test_a_player_only_lists_their_own_bookings(): void
    {
        ['pitch' => $pitch, 'slots' => $slots] = $this->pitchWithSlots(2);
        $mine = $this->player();
        $someoneElse = $this->player();

        app(BookingService::class)->book($mine, $pitch, [$slots[0]->id]);
        app(BookingService::class)->book($someoneElse, $pitch, [$slots[1]->id]);

        Sanctum::actingAs($mine);

        $this->getJson(route('api.bookings.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_booking_validation_rejects_unknown_slots(): void
    {
        ['pitch' => $pitch] = $this->pitchWithSlots(1);
        Sanctum::actingAs($this->player());

        $this->postJson(route('api.bookings.store'), [
            'pitch_id' => $pitch->id,
            'slots' => [999999],
        ])->assertStatus(422)->assertJsonValidationErrors('slots.0');
    }

    public function test_the_pitch_list_is_public_and_paginated(): void
    {
        $this->pitchWithSlots(1);

        $this->getJson(route('api.pitches.index'))
            ->assertOk()
            ->assertJsonStructure(['data' => [['id', 'name', 'slug', 'price_per_hour']]]);
    }

    public function test_cancelling_through_the_api_returns_the_cancelled_booking(): void
    {
        ['pitch' => $pitch, 'slots' => $slots] = $this->pitchWithSlots(1);
        $player = $this->player();
        $booking = app(BookingService::class)->book($player, $pitch, [$slots[0]->id]);

        Sanctum::actingAs($player);

        $this->deleteJson(route('api.bookings.destroy', $booking->reference))
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertSame(1, Booking::query()->count());
    }
}
