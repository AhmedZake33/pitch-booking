<?php

namespace App\Models;

use App\Enums\SlotStatus;
use Database\Factories\SlotFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Slot extends Model
{
    /** @use HasFactory<SlotFactory> */
    use HasFactory;

    protected $fillable = [
        'pitch_id',
        'starts_at',
        'ends_at',
        'price_cents',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'price_cents' => 'integer',
            'status' => SlotStatus::class,
        ];
    }

    /** @return BelongsTo<Pitch, $this> */
    public function pitch(): BelongsTo
    {
        return $this->belongsTo(Pitch::class);
    }

    /** @return HasOne<BookingSlot, $this> */
    public function bookingSlot(): HasOne
    {
        return $this->hasOne(BookingSlot::class);
    }

    public function isBooked(): bool
    {
        return $this->bookingSlot()->exists();
    }

    /** @param Builder<Slot> $query */
    public function scopeBetween(Builder $query, \DateTimeInterface $from, \DateTimeInterface $to): void
    {
        $query->where('starts_at', '>=', $from)->where('starts_at', '<', $to);
    }
}
