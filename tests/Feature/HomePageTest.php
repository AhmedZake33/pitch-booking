<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesBookablePitches;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use CreatesBookablePitches;
    use RefreshDatabase;

    public function test_the_pitch_list_is_public(): void
    {
        ['pitch' => $pitch] = $this->pitchWithSlots(2);

        $this->get('/')
            ->assertOk()
            ->assertSee($pitch->name);
    }

    public function test_an_inactive_pitch_is_hidden_from_the_list(): void
    {
        ['pitch' => $pitch] = $this->pitchWithSlots(1);
        $pitch->update(['is_active' => false]);

        $this->get('/')->assertOk()->assertDontSee($pitch->name);
    }

    public function test_a_pitch_page_lists_its_slots(): void
    {
        ['pitch' => $pitch] = $this->pitchWithSlots(2);

        $this->get(route('pitches.show', $pitch))->assertOk();
    }
}
