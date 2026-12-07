<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Str;

class Facility extends Model
{
    public const VENUES = ['Club House', 'Outdoor Facilities', 'Skyfield Arena', 'Sports Complex'];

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
    ];

    protected function casts(): array
    {
        return [
            'allow_alumni' => 'boolean',
            'allow_public' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function units(): HasMany
    {
        return $this->hasMany(Unit::class);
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

    public function admins(): BelongsToMany
    {
        return $this->belongsToMany(Admin::class, 'facility_admin', 'facility_id', 'admin_id', 'id', 'user_id')->withTimestamps();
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
        $members = array_filter(['student', 'staff'], fn ($role) => $this->hasPriceFor($role));

        return array_merge(array_values($members), $this->outsiderRoles());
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
