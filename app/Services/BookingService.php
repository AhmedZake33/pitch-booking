<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\SlotStatus;
use App\Exceptions\BookingConflictException;
use App\Exceptions\InvalidBookingException;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Pitch;
use App\Models\Slot;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class BookingService
{
    public function __construct(private readonly PriceCalculator $prices) {}

    /**
     * Book one or more slots of a pitch.
     *
     * The transaction plus the unique index on booking_slots.slot_id is what keeps two
     * players from getting the same slot. The pre-check below only exists to return a
     * friendly message; the database is the real guard.
     *
     * @param  list<int>  $slotIds
     *
     * @throws BookingConflictException
     * @throws InvalidBookingException
     */
    public function book(User $user, Pitch $pitch, array $slotIds, ?string $notes = null): Booking
    {
        $slotIds = array_values(array_unique(array_map('intval', $slotIds)));

        if ($slotIds === []) {
            throw new InvalidBookingException('Pick at least one slot.');
        }

        return DB::transaction(function () use ($user, $pitch, $slotIds, $notes): Booking {
            /** @var Collection<int, Slot> $slots */
            $slots = Slot::query()
                ->where('pitch_id', $pitch->id)
                ->whereIn('id', $slotIds)
                ->orderBy('starts_at')
                ->lockForUpdate()
                ->get();

            if ($slots->count() !== count($slotIds)) {
                throw new InvalidBookingException('Some of the selected slots do not belong to this pitch.');
            }

            if (! $pitch->is_active) {
                throw new InvalidBookingException('This pitch is not accepting bookings right now.');
            }

            if ($slots->contains(fn (Slot $slot) => $slot->status !== SlotStatus::Available)) {
                throw new InvalidBookingException('One of the selected slots is not bookable.');
            }

            if ($slots->contains(fn (Slot $slot) => $slot->starts_at->isPast())) {
                throw new InvalidBookingException('One of the selected slots is already in the past.');
            }

            if ($this->slotsAreTaken($slots->pluck('id')->all())) {
                throw new BookingConflictException('Someone booked one of those slots a moment before you. Pick another.');
            }

            $booking = Booking::create([
                'reference' => $this->uniqueReference(),
                'user_id' => $user->id,
                'pitch_id' => $pitch->id,
                'status' => BookingStatus::Pending,
                'total_cents' => $this->prices->totalFor($slots),
                'currency' => $pitch->currency,
                'notes' => $notes,
                'booked_at' => now(),
                'expires_at' => now()->addMinutes(Booking::HOLD_MINUTES),
            ]);

            try {
                foreach ($slots as $slot) {
                    $booking->bookingSlots()->create([
                        'slot_id' => $slot->id,
                        'price_cents' => $slot->price_cents,
                    ]);
                }
            } catch (QueryException $exception) {
                if ($this->isUniqueViolation($exception)) {
                    throw new BookingConflictException('Someone booked one of those slots a moment before you. Pick another.');
                }

                throw $exception;
            }

            return $booking->load(['bookingSlots.slot', 'pitch', 'user']);
        });
    }

    /**
     * Cancel a booking and release its slots so they can be sold again.
     *
     * The slot links are deleted because booking_slots.slot_id is unique; what was booked
     * is preserved on the booking itself in slot_snapshot.
     */
    public function cancel(Booking $booking, BookingStatus $status = BookingStatus::Cancelled): Booking
    {
        if (! in_array($status, [BookingStatus::Cancelled, BookingStatus::Expired], true)) {
            throw new InvalidBookingException('Only cancellation and expiry release slots.');
        }

        return DB::transaction(function () use ($booking, $status): Booking {
            /** @var Booking $locked */
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->getKey());

            if (! $locked->status->isCancellable()) {
                throw new InvalidBookingException('This booking can no longer be cancelled.');
            }

            $links = $locked->bookingSlots()->with('slot')->get();

            $locked->update([
                'status' => $status,
                'cancelled_at' => now(),
                'slot_snapshot' => $links->map(fn (BookingSlot $link) => [
                    'slot_id' => $link->slot_id,
                    'starts_at' => $link->slot?->starts_at?->toIso8601String(),
                    'ends_at' => $link->slot?->ends_at?->toIso8601String(),
                    'price_cents' => $link->price_cents,
                ])->all(),
            ]);

            $locked->bookingSlots()->delete();

            return $locked->refresh();
        });
    }

    public function expire(Booking $booking): Booking
    {
        return $this->cancel($booking, BookingStatus::Expired);
    }

    /**
     * @param  list<int>  $slotIds
     */
    public function slotsAreTaken(array $slotIds): bool
    {
        return BookingSlot::query()
            ->whereIn('slot_id', $slotIds)
            ->exists();
    }

    private function uniqueReference(): string
    {
        do {
            $reference = 'PB-'.Str::upper(Str::random(8));
        } while (Booking::query()->where('reference', $reference)->exists());

        return $reference;
    }

    private function isUniqueViolation(QueryException $exception): bool
    {
        $sqlState = (string) ($exception->errorInfo[0] ?? $exception->getCode());

        return in_array($sqlState, ['23000', '23505'], true)
            || str_contains(Str::lower($exception->getMessage()), 'unique');
    }
}
