<?php

namespace Tests\Concerns;

use App\Models\Pitch;
use App\Models\Slot;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

trait CreatesBookablePitches
{
    protected function owner(): User
    {
        return User::factory()->pitchOwner()->create();
    }

    protected function player(): User
    {
        return User::factory()->create();
    }

    /**
     * A pitch with $count hourly slots starting $daysFromNow at 18:00 UTC.
     *
     * @return array{pitch: Pitch, slots: Collection<int, Slot>}
     */
    protected function pitchWithSlots(int $count = 3, int $daysFromNow = 2, int $priceCents = 30000, ?User $owner = null): array
    {
        $pitch = Pitch::factory()->create([
            'owner_id' => ($owner ?? $this->owner())->id,
            'price_per_hour_cents' => $priceCents,
        ]);

        $start = Carbon::now()->addDays($daysFromNow)->setTime(18, 0);

        $slots = collect(range(0, $count - 1))->map(fn (int $index) => Slot::factory()->startingAt($start->copy()->addHours($index))->create([
            'pitch_id' => $pitch->id,
            'price_cents' => $priceCents,
        ]));

        return ['pitch' => $pitch, 'slots' => $slots];
    }
}
