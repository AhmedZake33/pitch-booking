<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when a slot is no longer free at the moment the booking is written.
 * The unique index on booking_slots.slot_id is the source of truth here;
 * this exception only translates that database error into a clean response.
 */
class BookingConflictException extends RuntimeException
{
    public function render($request)
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $this->getMessage()], 409);
        }

        return back()->withErrors(['slots' => $this->getMessage()]);
    }
}
