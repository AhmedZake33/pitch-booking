<?php

namespace App\Queries;

use App\Models\Pitch;
use App\Models\Slot;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Slots are stored in UTC. A "day" is always the day in the viewer's timezone,
 * so the query window is that day converted to UTC.
 */
final class PitchAvailability
{
    /** @return Collection<int, Slot> */
    public function forDay(Pitch $pitch, CarbonImmutable $localDay, string $timezone): Collection
    {
        $from = $localDay->setTimezone($timezone)->startOfDay()->setTimezone('UTC');
        $to = $from->addDay();

        return $pitch->slots()
            ->between($from, $to)
            ->with('bookingSlot')
            ->orderBy('starts_at')
            ->get();
    }

    /** The local day a request asked for, defaulting to today in the viewer's timezone. */
    public function resolveDay(?string $date, string $timezone): CarbonImmutable
    {
        if (filled($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1) {
            return CarbonImmutable::createFromFormat('Y-m-d', $date, $timezone)->startOfDay();
        }

        return CarbonImmutable::now($timezone)->startOfDay();
    }
}
