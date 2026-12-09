<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    /** A booking is visible to the player who made it and to the pitch owner. */
    public function view(User $user, Booking $booking): bool
    {
        return $user->isAdmin()
            || $booking->user_id === $user->id
            || $booking->pitch?->owner_id === $user->id;
    }

    public function cancel(User $user, Booking $booking): bool
    {
        return $this->view($user, $booking);
    }

    /** Paying is the same audience as viewing; the booking state is checked in the controller. */
    public function pay(User $user, Booking $booking): bool
    {
        return $this->view($user, $booking);
    }
}
