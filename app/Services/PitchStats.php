<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Pitch;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Booking and revenue reporting for pitch owners.
 *
 * Two rules make the numbers mean what an owner expects:
 *  - a booking is counted on the day the pitch is *played* (the slot's local date),
 *    not the day it was booked, and each slot contributes its own price;
 *  - every period boundary is computed in the owner's timezone and only then
 *    converted to the UTC window used to query slots.
 */
final class PitchStats
{
    public const PERIODS = ['day', 'month'];

    /**
     * Per-day buckets for one pitch, ending today in the owner's timezone.
     *
     * @return array<int, array<string, mixed>>
     */
    public function daily(Pitch $pitch, string $timezone, int $days = 14): array
    {
        $today = CarbonImmutable::now($timezone)->startOfDay();

        return $this->buckets(
            collect([$pitch->id]),
            $today->subDays($days - 1),
            $today->addDay(),
            'day',
            $timezone,
        );
    }

    /**
     * Per-month buckets for one pitch, ending this month in the owner's timezone.
     *
     * @return array<int, array<string, mixed>>
     */
    public function monthly(Pitch $pitch, string $timezone, int $months = 6): array
    {
        $thisMonth = CarbonImmutable::now($timezone)->startOfMonth();

        return $this->buckets(
            collect([$pitch->id]),
            $thisMonth->subMonths($months - 1),
            $thisMonth->addMonth(),
            'month',
            $timezone,
        );
    }

    /**
     * Current period against the period immediately before it.
     *
     * @return array<string, mixed>
     */
    public function compare(Pitch $pitch, string $period, string $timezone): array
    {
        $period = $this->normalizePeriod($period);
        [$from, $to] = $this->currentRange($period, $timezone);

        $current = $this->totals($this->buckets(collect([$pitch->id]), $from, $to, $period, $timezone));
        $previous = $this->totals($this->buckets(
            collect([$pitch->id]),
            $this->previousRangeStart($period, $from),
            $from,
            $period,
            $timezone,
        ));

        return [
            'period' => $period,
            'from' => $from->format($period === 'day' ? 'Y-m-d' : 'Y-m'),
            'current' => $current,
            'previous' => $previous,
            'change' => [
                'bookings' => $this->change($current['bookings'], $previous['bookings']),
                'revenue_cents' => $this->change($current['revenue_cents'], $previous['revenue_cents']),
            ],
        ];
    }

    /**
     * Everything the owner dashboard needs: one row per pitch, owner totals and a trend.
     *
     * @param  Collection<int, Pitch>  $pitches
     * @return array<string, mixed>
     */
    public function overview(Collection $pitches, string $period, string $timezone): array
    {
        $period = $this->normalizePeriod($period);
        $ids = $pitches->pluck('id');

        $rows = $pitches->map(function (Pitch $pitch) use ($period, $timezone): array {
            $comparison = $this->compare($pitch, $period, $timezone);

            return [
                'pitch' => [
                    'id' => $pitch->id,
                    'name' => $pitch->name,
                    'slug' => $pitch->slug,
                    'city' => $pitch->city,
                    'currency' => $pitch->currency,
                ],
                ...$comparison,
            ];
        })->values()->all();

        $trend = $period === 'day'
            ? $this->buckets($ids, CarbonImmutable::now($timezone)->startOfDay()->subDays(13), CarbonImmutable::now($timezone)->startOfDay()->addDay(), 'day', $timezone)
            : $this->buckets($ids, CarbonImmutable::now($timezone)->startOfMonth()->subMonths(5), CarbonImmutable::now($timezone)->startOfMonth()->addMonth(), 'month', $timezone);

        return [
            'period' => $period,
            'timezone' => $timezone,
            'pitches' => $rows,
            'totals' => $this->totals($trend),
            'trend' => $trend,
        ];
    }

    /** @return array<string, int|float> */
    public function totals(array $buckets): array
    {
        $bookings = 0;
        $revenue = 0;
        $bookedSlots = 0;
        $totalSlots = 0;
        $blockedSlots = 0;

        foreach ($buckets as $bucket) {
            $bookings += $bucket['bookings'];
            $revenue += $bucket['revenue_cents'];
            $bookedSlots += $bucket['booked_slots'];
            $totalSlots += $bucket['total_slots'];
            $blockedSlots += $bucket['blocked_slots'];
        }

        $bookable = $totalSlots - $blockedSlots;

        return [
            'bookings' => $bookings,
            'revenue_cents' => $revenue,
            'booked_slots' => $bookedSlots,
            'total_slots' => $totalSlots,
            'blocked_slots' => $blockedSlots,
            'occupancy' => $bookable > 0 ? round($bookedSlots / $bookable, 3) : 0.0,
        ];
    }

    /**
     * @param  Collection<int, int>  $pitchIds
     * @return array<int, array<string, mixed>>
     */
    private function buckets(Collection $pitchIds, CarbonImmutable $fromLocal, CarbonImmutable $toLocal, string $granularity, string $timezone): array
    {
        $fromUtc = $fromLocal->setTimezone('UTC');
        $toUtc = $toLocal->setTimezone('UTC');

        $buckets = [];
        foreach ($this->periodKeys($fromLocal, $toLocal, $granularity) as $key) {
            $buckets[$key] = [
                'period' => $key,
                'bookings' => 0,
                'revenue_cents' => 0,
                'booked_slots' => 0,
                'total_slots' => 0,
                'blocked_slots' => 0,
                'occupancy' => 0.0,
            ];
        }

        if ($pitchIds->isEmpty()) {
            return array_values($buckets);
        }

        DB::table('slots')
            ->whereIn('pitch_id', $pitchIds)
            ->where('starts_at', '>=', $fromUtc->format('Y-m-d H:i:s'))
            ->where('starts_at', '<', $toUtc->format('Y-m-d H:i:s'))
            ->select('starts_at', 'status')
            ->get()
            ->each(function (object $slot) use (&$buckets, $granularity, $timezone): void {
                $key = $this->keyFor($slot->starts_at, $granularity, $timezone);

                if (! isset($buckets[$key])) {
                    return;
                }

                $buckets[$key]['total_slots']++;

                if ($slot->status === 'blocked') {
                    $buckets[$key]['blocked_slots']++;
                }
            });

        $seenBookings = [];

        DB::table('booking_slots')
            ->join('slots', 'slots.id', '=', 'booking_slots.slot_id')
            ->join('bookings', 'bookings.id', '=', 'booking_slots.booking_id')
            ->whereIn('slots.pitch_id', $pitchIds)
            ->whereIn('bookings.status', [BookingStatus::Pending->value, BookingStatus::Confirmed->value])
            ->where('slots.starts_at', '>=', $fromUtc->format('Y-m-d H:i:s'))
            ->where('slots.starts_at', '<', $toUtc->format('Y-m-d H:i:s'))
            ->select('slots.starts_at', 'booking_slots.price_cents', 'bookings.id as booking_id')
            ->get()
            ->each(function (object $row) use (&$buckets, &$seenBookings, $granularity, $timezone): void {
                $key = $this->keyFor($row->starts_at, $granularity, $timezone);

                if (! isset($buckets[$key])) {
                    return;
                }

                $buckets[$key]['booked_slots']++;
                $buckets[$key]['revenue_cents'] += (int) $row->price_cents;
                $seenBookings[$key][$row->booking_id] = true;
            });

        foreach ($buckets as $key => $bucket) {
            $bookable = $bucket['total_slots'] - $bucket['blocked_slots'];
            $buckets[$key]['bookings'] = count($seenBookings[$key] ?? []);
            $buckets[$key]['occupancy'] = $bookable > 0
                ? round($bucket['booked_slots'] / $bookable, 3)
                : 0.0;
        }

        return array_values($buckets);
    }

    /** @return list<string> */
    private function periodKeys(CarbonImmutable $fromLocal, CarbonImmutable $toLocal, string $granularity): array
    {
        $format = $granularity === 'day' ? 'Y-m-d' : 'Y-m';
        $keys = [];
        $cursor = $fromLocal->startOfDay();

        while ($cursor->lessThan($toLocal)) {
            $keys[] = $cursor->format($format);
            $cursor = $granularity === 'day' ? $cursor->addDay() : $cursor->addMonth();
        }

        return $keys;
    }

    private function keyFor(string $utcTimestamp, string $granularity, string $timezone): string
    {
        return CarbonImmutable::parse($utcTimestamp, 'UTC')
            ->setTimezone($timezone)
            ->format($granularity === 'day' ? 'Y-m-d' : 'Y-m');
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    private function currentRange(string $period, string $timezone): array
    {
        $now = CarbonImmutable::now($timezone);

        return $period === 'day'
            ? [$now->startOfDay(), $now->startOfDay()->addDay()]
            : [$now->startOfMonth(), $now->startOfMonth()->addMonth()];
    }

    private function previousRangeStart(string $period, CarbonImmutable $from): CarbonImmutable
    {
        return $period === 'day' ? $from->subDay() : $from->subMonth();
    }

    private function change(int|float $current, int|float $previous): ?float
    {
        if ($previous == 0) {
            return $current == 0 ? 0.0 : null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }

    private function normalizePeriod(string $period): string
    {
        return in_array($period, self::PERIODS, true) ? $period : 'month';
    }
}
