<?php

namespace App\Http\Resources;

use App\Models\Slot;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Slot */
class SlotResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        // Render in the zone the caller asked for, then the viewer's own zone.
        $requested = $request->input('timezone');
        $timezone = is_string($requested) && in_array($requested, timezone_identifiers_list(), true)
            ? $requested
            : ($request->user()?->timezone ?? config('app.display_timezone', 'Africa/Cairo'));
        $booked = $this->relationLoaded('bookingSlot') ? $this->bookingSlot !== null : $this->bookingSlot()->exists();

        return [
            'id' => $this->id,
            'starts_at' => $this->starts_at->toIso8601String(),
            'ends_at' => $this->ends_at->toIso8601String(),
            'starts_at_local' => $this->starts_at->copy()->timezone($timezone)->format('H:i'),
            'ends_at_local' => $this->ends_at->copy()->timezone($timezone)->format('H:i'),
            'date_local' => $this->starts_at->copy()->timezone($timezone)->format('Y-m-d'),
            'price' => [
                'cents' => $this->price_cents,
                'formatted' => Money::format($this->price_cents, $this->pitch?->currency ?? 'EGP'),
            ],
            'status' => $this->status->value,
            'is_booked' => $booked,
            'is_bookable' => $this->status->value === 'available' && ! $booked && $this->starts_at->isFuture(),
        ];
    }
}
