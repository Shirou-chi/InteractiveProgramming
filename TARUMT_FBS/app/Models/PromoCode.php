<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PromoCode extends Model
{
    protected $fillable = [
        'code',
        'discount_type',
        'discount_value',
        'starts_at',
        'ends_at',
        'max_uses',
    ];

    protected function casts(): array
    {
        return [
            'discount_value' => 'decimal:2',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function scopeWithUseCount($query)
    {
        return $query->withCount(['payments as uses_count' => fn ($payments) => self::countsAsUse($payments)]);
    }

    private static function countsAsUse($payments)
    {
        return $payments->where(function ($query) {
            $query->whereIn('status', ['paid', 'partially_refunded'])
                ->orWhere(function ($query) {
                    $query->where('status', 'pending')->where('due_at', '>', now());
                });
        });
    }

    public function usesCount($exceptBookingId = null)
    {
        if (! $exceptBookingId && isset($this->attributes['uses_count'])) {
            return $this->attributes['uses_count'];
        }

        $query = self::countsAsUse($this->payments());

        if ($exceptBookingId) {
            $query->where('booking_id', '!=', $exceptBookingId);
        }

        return $query->count();
    }

    public function status()
    {
        if ($this->ends_at <= $this->starts_at) {
            return 'Deactivated';
        }

        if ($this->ends_at->isPast()) {
            return 'Expired';
        }

        if ($this->max_uses !== null && $this->usesCount() >= $this->max_uses) {
            return 'Used up';
        }

        if ($this->starts_at->isFuture()) {
            return 'Scheduled';
        }

        return 'Active';
    }
}
