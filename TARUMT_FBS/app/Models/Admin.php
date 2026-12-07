<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

class Admin extends Model
{
    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'user_id',
        'granted_at',
        'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'granted_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public static function current(): ?Admin
    {
        if (Auth::check()) {
            $admin = Auth::user()->admin;

            return $admin && $admin->revoked_at === null ? $admin : null;
        }

        if (! config('auth.demo_fallback')) {
            return null;
        }

        return Admin::whereHas('user', function ($query) {
            $query->where('email', 'admin@tarc.edu.my');
        })->first();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function facilities(): BelongsToMany
    {
        return $this->belongsToMany(Facility::class, 'facility_admin', 'admin_id', 'facility_id', 'user_id', 'id')->withTimestamps();
    }

    public function approvedBookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'approved_by', 'user_id');
    }

    public function reviewedRefunds(): HasMany
    {
        return $this->hasMany(Refund::class, 'reviewed_by', 'user_id');
    }

    public function reviewedAppeals(): HasMany
    {
        return $this->hasMany(PenaltyAppeal::class, 'reviewed_by', 'user_id');
    }

    public function verifiedAlumni(): HasMany
    {
        return $this->hasMany(AlumniProfile::class, 'verified_by', 'user_id');
    }

    public function assignedDamageReports(): HasMany
    {
        return $this->hasMany(DamageReport::class, 'assigned_to', 'user_id');
    }
}
