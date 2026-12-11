<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Admin extends Model
{
    public const ROLE_FACILITY_ADMIN = 'facility_admin';

    public const ROLE_SUPER_ADMIN = 'super_admin';

    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'user_id',
        'granted_at',
        'revoked_at',
        'role',
        'must_change_password',
    ];

    protected function casts(): array
    {
        return [
            'granted_at' => 'datetime',
            'revoked_at' => 'datetime',
            'must_change_password' => 'boolean',
        ];
    }

    public static function current(): ?Admin
    {
        $admin = Auth::user()?->admin;

        if (! $admin || $admin->revoked_at !== null) {
            return null;
        }

        return $admin;
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN && $this->revoked_at === null;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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
