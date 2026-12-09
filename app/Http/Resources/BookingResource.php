<?php

namespace App\Http\Resources;

use App\Models\Booking;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Booking */
class BookingResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'status' => $this->status->value,
            'total' => [
                'cents' => $this->total_cents,
                'formatted' => Money::format($this->total_cents, $this->currency),
            ],
            'currency' => $this->currency,
            'notes' => $this->notes,
            'booked_at' => $this->booked_at?->toIso8601String(),
            'expires_at' => $this->expires_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'pitch' => $this->whenLoaded('pitch', fn () => [
                'id' => $this->pitch->id,
                'name' => $this->pitch->name,
                'slug' => $this->pitch->slug,
                'city' => $this->pitch->city,
            ]),
            'slots' => SlotResource::collection($this->whenLoaded('slots')),
            'payments' => $this->whenLoaded('payments', fn () => $this->payments->map(fn ($payment) => [
                'id' => $payment->id,
                'provider' => $payment->provider,
                'status' => $payment->status->value,
                'amount_cents' => $payment->amount_cents,
                'currency' => $payment->currency,
                'amount' => Money::format($payment->amount_cents, $payment->currency),
                'paid_at' => $payment->paid_at?->toIso8601String(),
            ])),
        ];
    }
}
