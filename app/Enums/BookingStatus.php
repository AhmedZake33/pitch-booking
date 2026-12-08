<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    /** Pending and confirmed bookings still hold their slots. */
    public function holdsSlots(): bool
    {
        return $this === self::Pending || $this === self::Confirmed;
    }

    public function isCancellable(): bool
    {
        return $this->holdsSlots();
    }

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
