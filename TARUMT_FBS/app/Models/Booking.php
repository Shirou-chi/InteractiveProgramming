<?php

/** Author: Low Jwen Siong (M3 Booking & Queue) */

namespace App\Models;

use App\Services\BookingRules;
use App\Services\OpenMatchSeats;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    protected $fillable = [
        'member_id',
        'approved_by',
        'unit_id',
        'booking_as',
        'starts_at',
        'ends_at',
        'status',
        'qr_token',
        'checked_in_at',
        'purpose',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'checked_in_at' => 'datetime',
        ];
    }

    public function windows()
    {
        if ($this->purpose && ! $this->ends_at->isSameDay($this->starts_at)) {
            return BookingRules::dailyWindows($this->starts_at, $this->ends_at);
        }

        return [[$this->starts_at, $this->ends_at]];
    }

    public function overlaps($from, $to)
    {
        foreach ($this->windows() as [$start, $end]) {
            if ($start < $to && $end > $from) {
                return true;
            }
        }

        return false;
    }

    public function totalHours()
    {
        $hours = 0;

        foreach ($this->windows() as [$start, $end]) {
            $hours += $start->diffInHours($end);
        }

        return $hours;
    }

    public function dateText()
    {
        if ($this->ends_at->isSameDay($this->starts_at)) {
            return $this->starts_at->format('D j M Y');
        }

        return $this->starts_at->format('D j M') . ' to ' . $this->ends_at->format('D j M Y');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'member_id', 'user_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'approved_by', 'user_id');
    }

    public function rentals(): HasMany
    {
        return $this->hasMany(Rental::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function bookingParticipants(): HasMany
    {
        return $this->hasMany(BookingParticipant::class);
    }

    public function openMatch(): HasOne
    {
        return $this->hasOne(OpenMatch::class);
    }

    public function penalty(): HasOne
    {
        return $this->hasOne(Penalty::class);
    }

    public function scopeHeldOpenMatch($query)
    {
        return $query->where('status', 'pending')
            ->whereHas('openMatch')
            ->whereHas('payments', function ($query) {
                $query->where('status', 'pending')
                    ->where('due_at', '>', now()->subHours(OpenMatchSeats::REST_HOURS))
                    ->whereHas('shares', function ($query) {
                        $query->where('status', 'paid')->whereColumn('payment_shares.member_id', 'bookings.member_id');
                    });
            });
    }

    public function scopeHeldSplit($query)
    {
        return $query->where('status', 'pending')
            ->whereHas('payments', function ($query) {
                $query->where('status', 'pending')
                    ->whereHas('shares')
                    ->where(function ($query) {
                        $query->where('due_at', '>', now())
                            ->orWhereHas('shares', fn ($query) => $query->where('status', 'paid'));
                    });
            });
    }

    public function isHeldOpenMatch(): bool
    {
        return static::heldOpenMatch()->whereKey($this->id)->exists();
    }

    public function isSplit(): bool
    {
        return PaymentShare::whereIn('payment_id', $this->payments()->select('id'))->exists();
    }

    public function hasShareFor($memberId): bool
    {
        return PaymentShare::whereIn('payment_id', $this->payments()->select('id'))->where('member_id', $memberId)->exists();
    }
}
