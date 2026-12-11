<?php

/** Author: Ching Yong Le (M2 Facility & Schedule) */

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Str;

class Facility extends Model
{
    public const VENUES = ['CITC', 'Club House', 'Library', 'Outdoor Facilities', 'Skyfield Arena', 'Sports Complex'];

    public const MAX_PHOTOS = 8;

    protected $attributes = ['is_active' => true];

    protected $fillable = [
        'category_id',
        'name',
        'allow_alumni',
        'allow_public',
        'building',
        'booking_mode',
        'opens_at',
        'closes_at',
        'photo',
        'gallery_photos',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'allow_alumni' => 'boolean',
            'allow_public' => 'boolean',
            'gallery_photos' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function units(): HasMany
    {
        return $this->hasMany(Unit::class);
    }

    public function unitsInNameOrder(): Collection
    {
        return $this->units()->orderBy('id')->get()->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values();
    }

    public function bookings(): HasManyThrough
    {
        return $this->hasManyThrough(Booking::class, Unit::class);
    }

    public function equipment(): HasMany
    {
        return $this->hasMany(Equipment::class);
    }

    public function prices(): HasMany
    {
        return $this->hasMany(Price::class);
    }

    public function closures(): HasMany
    {
        return $this->hasMany(Closure::class);
    }

    public function photoUrl(): ?string
    {
        if ($this->photo === null) {
            return null;
        }

        if (str_contains($this->photo, 'facility-photos/')) {
            return route('facility.photo', $this);
        }

        return asset('images/facilities/' . $this->photo);
    }

    public function galleryPhotoUrls(): array
    {
        return array_map(
            fn ($index) => route('facility.photo', ['facility' => $this, 'photoIndex' => $index]),
            array_keys($this->gallery_photos ?? []),
        );
    }

    public function floorName(): string
    {
        return $this->units->first()->floor ?? '';
    }

    public function sizeLabel(): string
    {
        $units = $this->units->where('is_active', true);

        if ($this->booking_mode === 'shared') {
            return ($units->first()->max_pax ?? 0) . ' spots per session';
        }

        return $units->count() . ' ' . Str::plural('unit', $units->count());
    }

    public function outsiderRoles(): array
    {
        $roles = [];

        if ($this->allow_alumni && $this->hasPriceFor('alumni')) {
            $roles[] = 'alumni';
        }

        if ($this->allow_public && $this->hasPriceFor('public')) {
            $roles[] = 'public';
        }

        return $roles;
    }

    public function bookableRoles(): array
    {
        $roles = [];

        foreach (['student', 'staff'] as $role) {
            if ($this->hasPriceFor($role)) {
                $roles[] = $role;
            }
        }

        return array_merge($roles, $this->outsiderRoles());
    }

    public function hasPriceFor(string $role): bool
    {
        return $this->prices->where('role', $role)->isNotEmpty();
    }

    public function lowestPaidPrice(): ?string
    {
        return $this->prices
            ->whereIn('role', $this->outsiderRoles())
            ->where('amount', '>', 0)
            ->min('amount');
    }

    public function priceLabel(string $role, string $dayType): string
    {
        if (in_array($role, ['student', 'staff'])) {
            return 'Free';
        }

        $price = $this->prices->where('role', $role)->where('day_type', $dayType)->first();

        if ($price === null) {
            return 'Not open';
        }

        return $price->amount > 0 ? 'RM' . $price->amount : 'Free';
    }
}
