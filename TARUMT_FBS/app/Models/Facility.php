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

    public const STOCK_GALLERY = [
        'badminton1.jpg' => ['badminton2.jpg', 'badminton3.jpg'],
        'basketball3x31.jpg' => ['basketball3x32.jpg', 'basketball3x33.jpg'],
        'basketballfull1.jpg' => ['basketballfull2.jpg', 'basketballfull3.jpg'],
        'football1.jpg' => ['football2.jpg', 'football3.jpg', 'football4.jpg'],
        'futsal1.jpg' => ['futsal2.jpg', 'fuitsal3.jpg'],
        'gym-arenaskyfield1.jpg' => ['gym-arenaskyfield2.jpg', 'gym-arenaskyfield3.jpg', 'gym-arenaskyfield4.jpg'],
        'gym1.jpg' => ['gym3.jpg'],
        'martialartfoyer1.jpg' => ['martialartfoyer2.jpg', 'martialartfoyer3.jpg'],
        'pickleball-sportcomplex1.jpg' => ['pickleball-sportcomplex.jpg', 'pickleball-sportcomplex2.jpg'],
        'pickleball1.jpg' => ['pickleball2.jpg'],
        'snooker1.jpg' => ['snooker2.jpg', 'snooker3.jpg'],
        'squash1.jpg' => ['squash2.jpg', 'sqaush3.jpg'],
        'swimming2.jpg' => ['swimming.jpg', 'swimming3.jpg', 'swimming4.jpg', 'swimming5.jpg'],
        'tennis1.jpg' => ['tennis2.jpg'],
        'track1.jpg' => ['track2.jpg', 'track3.jpg'],
    ];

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
        $urls = [];

        foreach (($this->gallery_photos ?? []) as $index => $name) {
            if ($name === $this->photo) {
                continue;
            }

            if (str_starts_with($name, 'facility-photos/')) {
                $urls[$index] = route('facility.photo', ['facility' => $this, 'photoIndex' => $index]);
            } else {
                $urls[$index] = asset('images/facilities/' . $name);
            }
        }

        return $urls;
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
