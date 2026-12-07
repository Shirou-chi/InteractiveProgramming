<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Member extends Model
{
    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'user_id',
        'member_no',
        'joined_at',
        'phone_number',
        'email',
    ];

    protected function casts(): array
    {
        return [
            'joined_at' => 'datetime',
        ];
    }

    public static function current(): ?Member
    {
        return Member::whereHas('user', function ($query) {
            $query->where('email', 'demo@student.tarc.edu.my');
        })->first();
    }

    public function accountType(): string
    {
        if ($this->studentProfile !== null) {
            return 'student';
        }

        if ($this->staffProfile !== null) {
            return 'staff';
        }

        if ($this->alumniProfile !== null) {
            return 'alumni';
        }

        return 'public';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function studentProfile(): HasOne
    {
        return $this->hasOne(StudentProfile::class, 'member_id', 'user_id');
    }

    public function staffProfile(): HasOne
    {
        return $this->hasOne(StaffProfile::class, 'member_id', 'user_id');
    }

    public function alumniProfile(): HasOne
    {
        return $this->hasOne(AlumniProfile::class, 'member_id', 'user_id');
    }

    public function publicProfile(): HasOne
    {
        return $this->hasOne(PublicProfile::class, 'member_id', 'user_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'member_id', 'user_id');
    }

    public function bookingParticipants(): HasMany
    {
        return $this->hasMany(BookingParticipant::class, 'member_id', 'user_id');
    }

    public function paymentShares(): HasMany
    {
        return $this->hasMany(PaymentShare::class, 'member_id', 'user_id');
    }

    public function penalties(): HasMany
    {
        return $this->hasMany(Penalty::class, 'member_id', 'user_id');
    }

    public function damageReports(): HasMany
    {
        return $this->hasMany(DamageReport::class, 'reported_by', 'user_id');
    }
}
