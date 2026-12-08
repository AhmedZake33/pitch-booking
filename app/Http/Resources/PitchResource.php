<?php

namespace App\Http\Resources;

use App\Models\Pitch;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Pitch */
class PitchResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'address' => $this->address,
            'city' => $this->city,
            'surface' => $this->surface,
            'capacity' => $this->capacity,
            'price_per_hour' => [
                'cents' => $this->price_per_hour_cents,
                'formatted' => Money::format($this->price_per_hour_cents, $this->currency),
            ],
            'currency' => $this->currency,
            'opens_at' => $this->opens_at,
            'closes_at' => $this->closes_at,
            'slot_minutes' => $this->slot_minutes,
            'is_active' => $this->is_active,
            'owner' => $this->whenLoaded('owner', fn () => [
                'id' => $this->owner->id,
                'name' => $this->owner->name,
            ]),
            'slots_count' => $this->whenCounted('slots'),
        ];
    }
}
