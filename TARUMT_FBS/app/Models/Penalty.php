<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Penalty extends Model
{
    protected $fillable = [
        'booking_id',
        'rental_id',
        'amount',
        'reason',
        'member_id',
        'type',
        'ends_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'ends_at' => 'datetime',
        ];
    }

    public function isOver()
    {
        return $this->ends_at !== null && $this->ends_at->isPast();
    }

    public function days()
    {
        if ($this->ends_at === null) {
            return 0;
        }

        return (int) round($this->created_at->diffInDays($this->ends_at));
    }

    public function length()
    {
        if ($this->ends_at === null) {
            return '0-day';
        }

        $hours = (int) round($this->created_at->diffInHours($this->ends_at));

        return $hours > 24 && $hours % 24 === 0 ? ($hours / 24) . '-day' : $hours . '-hour';
    }

    public function badge()
    {
        if (in_array($this->status, ['active', 'appealed']) && $this->isOver()) {
            return ['neutral', 'Ended'];
        }

        $badges = [
            'active' => ['no-show', 'Active'],
            'appealed' => ['pending', 'Appeal pending'],
            'expired' => ['neutral', 'Ended'],
            'lifted' => ['confirmed', 'Lifted'],
        ];

        return $badges[$this->status] ?? ['neutral', ucfirst($this->status)];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'member_id', 'user_id');
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function rental(): BelongsTo
    {
        return $this->belongsTo(Rental::class);
    }

    public function appeals(): HasMany
    {
        return $this->hasMany(PenaltyAppeal::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
