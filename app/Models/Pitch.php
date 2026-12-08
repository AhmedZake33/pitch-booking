<?php

namespace App\Models;

use Database\Factories\PitchFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Pitch extends Model
{
    /** @use HasFactory<PitchFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'owner_id',
        'name',
        'slug',
        'description',
        'address',
        'city',
        'surface',
        'capacity',
        'price_per_hour_cents',
        'currency',
        'opens_at',
        'closes_at',
        'slot_minutes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'capacity' => 'integer',
            'price_per_hour_cents' => 'integer',
            'slot_minutes' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Pitch $pitch): void {
            if (blank($pitch->slug)) {
                $pitch->slug = Str::slug($pitch->name).'-'.Str::lower(Str::random(5));
            }
        });
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** @return HasMany<Slot, $this> */
    public function slots(): HasMany
    {
        return $this->hasMany(Slot::class);
    }

    /** @return HasMany<Booking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /** @param Builder<Pitch> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** @param Builder<Pitch> $query */
    public function scopeCity(Builder $query, ?string $city): void
    {
        $query->when(filled($city), fn (Builder $q) => $q->where('city', $city));
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
