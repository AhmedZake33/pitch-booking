<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    /** How long an unpaid booking keeps its slots before it is released. */
    public const HOLD_MINUTES = 30;

    protected $fillable = [
        'reference',
        'user_id',
        'pitch_id',
        'status',
        'total_cents',
        'currency',
        'notes',
        'booked_at',
        'expires_at',
        'cancelled_at',
        'slot_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'status' => BookingStatus::class,
            'total_cents' => 'integer',
            'booked_at' => 'datetime',
            'expires_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'slot_snapshot' => 'array',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Pitch, $this> */
    public function pitch(): BelongsTo
    {
        return $this->belongsTo(Pitch::class);
    }

    /** @return HasMany<BookingSlot, $this> */
    public function bookingSlots(): HasMany
    {
        return $this->hasMany(BookingSlot::class);
    }

    /** @return BelongsToMany<Slot, $this> */
    public function slots(): BelongsToMany
    {
        return $this->belongsToMany(Slot::class, 'booking_slots')
            ->withPivot('price_cents')
            ->withTimestamps();
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** @param Builder<Booking> $query */
    public function scopeHoldingSlots(Builder $query): void
    {
        $query->whereIn('status', [BookingStatus::Pending->value, BookingStatus::Confirmed->value]);
    }

    /** @param Builder<Booking> $query */
    public function scopeOverdue(Builder $query): void
    {
        $query->where('status', BookingStatus::Pending->value)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now());
    }

    public function isActive(): bool
    {
        return $this->status->holdsSlots();
    }
}
