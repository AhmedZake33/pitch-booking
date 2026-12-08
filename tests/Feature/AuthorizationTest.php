<?php

namespace Tests\Feature;

use App\Models\Pitch;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesBookablePitches;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use CreatesBookablePitches;
    use RefreshDatabase;

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get(route('bookings.index'))->assertRedirect(route('login'));
    }

    public function test_a_player_cannot_open_the_owner_area(): void
    {
        $this->actingAs($this->player())->get(route('owner.dashboard'))->assertForbidden();
    }

    public function test_a_pitch_owner_can_open_the_owner_area(): void
    {
        $this->actingAs($this->owner())->get(route('owner.dashboard'))->assertOk();
    }

    public function test_a_player_cannot_create_a_pitch(): void
    {
        $this->actingAs($this->player())->get(route('owner.pitches.create'))->assertForbidden();
        $this->actingAs($this->player())->post(route('owner.pitches.store'), [])->assertForbidden();
    }

    public function test_a_pitch_owner_cannot_see_another_owners_bookings(): void
    {
        ['pitch' => $pitch, 'slots' => $slots] = $this->pitchWithSlots(1);
        $booking = app(BookingService::class)->book($this->player(), $pitch, [$slots[0]->id]);
        $stranger = $this->owner();

        $this->actingAs($stranger, 'sanctum')
            ->getJson(route('api.bookings.show', $booking->reference))
            ->assertForbidden();

        $this->actingAs($pitch->owner, 'sanctum')
            ->getJson(route('api.bookings.show', $booking->reference))
            ->assertOk();
    }

    public function test_a_player_cannot_cancel_someone_elses_booking(): void
    {
        ['pitch' => $pitch, 'slots' => $slots] = $this->pitchWithSlots(1);
        $booking = app(BookingService::class)->book($this->player(), $pitch, [$slots[0]->id]);

        $this->actingAs($this->player())
            ->delete(route('bookings.cancel', $booking->reference))
            ->assertForbidden();
    }

    public function test_a_player_cancels_their_own_booking(): void
    {
        ['pitch' => $pitch, 'slots' => $slots] = $this->pitchWithSlots(1);
        $player = $this->player();
        $booking = app(BookingService::class)->book($player, $pitch, [$slots[0]->id]);

        $this->actingAs($player)
            ->delete(route('bookings.cancel', $booking->reference))
            ->assertRedirect();

        $this->assertSame('cancelled', $booking->refresh()->status->value);
    }

    public function test_the_owner_of_the_pitch_can_cancel_a_players_booking(): void
    {
        ['pitch' => $pitch, 'slots' => $slots] = $this->pitchWithSlots(1);
        $booking = app(BookingService::class)->book($this->player(), $pitch, [$slots[0]->id]);

        $this->actingAs($pitch->owner)
            ->delete(route('bookings.cancel', $booking->reference))
            ->assertRedirect();

        $this->assertSame('cancelled', $booking->refresh()->status->value);
    }

    public function test_an_admin_can_manage_any_pitch(): void
    {
        $pitch = Pitch::factory()->create();

        $this->assertTrue(User::factory()->admin()->create()->can('update', $pitch));
    }
}
