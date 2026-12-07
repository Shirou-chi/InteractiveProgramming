<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Facility extends Model
{
    protected $fillable = [
        'category_id',
        'name',
        'allow_alumni',
        'allow_public',
        'building',
        'booking_mode',
        'opens_at',
        'closes_at',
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
}
