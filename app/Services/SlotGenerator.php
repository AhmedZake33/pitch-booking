<?php

namespace App\Services;

use App\Models\Pitch;
use App\Models\Slot;
use Carbon\CarbonImmutable;

/**
 * Builds the bookable grid for a pitch.
 *
 * Opening hours are wall-clock times in the pitch's local timezone; each generated slot
 * is stored as UTC so the same slot reads correctly for every viewer.
 */
final class SlotGenerator
{
    public function generate(Pitch $pitch, string $timezone, int $days = 14, ?CarbonImmutable $from = null): int
    {
        $slotMinutes = $pitch->slot_minutes;
        $open = CarbonImmutable::createFromFormat('H:i', substr((string) $pitch->opens_at, 0, 5));
        $close = CarbonImmutable::createFromFormat('H:i', substr((string) $pitch->closes_at, 0, 5));

        $firstDay = ($from ?? CarbonImmutable::now($timezone))->startOfDay();
        $created = 0;

        for ($offset = 0; $offset < $days; $offset++) {
            $day = $firstDay->addDays($offset);

            $cursor = $day->setTime($open->hour, $open->minute)->setTimezone('UTC');
            $dayEnd = $day->setTime($close->hour, $close->minute)->setTimezone('UTC');

            while ($cursor->addMinutes($slotMinutes)->lessThanOrEqualTo($dayEnd)) {
                $slot = Slot::query()->firstOrCreate(
                    ['pitch_id' => $pitch->id, 'starts_at' => $cursor->format('Y-m-d H:i:s')],
                    [
                        'ends_at' => $cursor->addMinutes($slotMinutes)->format('Y-m-d H:i:s'),
                        'price_cents' => (int) round($pitch->price_per_hour_cents * ($slotMinutes / 60)),
                    ],
                );

                $created += $slot->wasRecentlyCreated ? 1 : 0;
                $cursor = $cursor->addMinutes($slotMinutes);
            }
        }

        return $created;
    }
}
