<?php

/** Author: Ching Yong Le (M2 Facility & Schedule) */

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Services\AvailabilityService;

class Rental extends Model
{
    const RETURN_STATUSES = ['returned', 'late', 'damaged'];

    const DEPOSIT_AMOUNT = 100.00;

    const RETURN_GRACE_MINUTES = 15;

    protected $fillable = [
        'booking_id',
        'equipment_id',
        'payment_id',
        'quantity',
        'unit_price',
        'deposit',
        'collected_at',
        'return_status',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'deposit' => 'decimal:2',
            'collected_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function unitPrice(): float
    {
        return (float) ($this->unit_price ?? $this->equipment->rental_price);
    }

    public function scopeHoldingStock(Builder $query): Builder
    {
        $now = now();

        return $query->whereNull('return_status')->where(function (Builder $query) use ($now) {
            $query->where(function (Builder $query) use ($now) {
                $query->whereNull('payment_id')
                    ->where('created_at', '>', $now->copy()->subMinutes(AvailabilityService::PENDING_HOLD_MINUTES));
            })->orWhereHas('payment', function (Builder $query) use ($now) {
                $query->whereIn('status', ['paid', 'partially_refunded'])
                    ->orWhere(function (Builder $query) use ($now) {
                        $query->where('status', 'pending')->where(function (Builder $query) use ($now) {
                            $query->where('due_at', '>', $now)
                                ->orWhere(function (Builder $query) use ($now) {
                                    $query->whereNull('due_at')
                                        ->where('created_at', '>', $now->copy()->subMinutes(AvailabilityService::PENDING_HOLD_MINUTES));
                                });
                        });
                    });
            });
        });
    }

    public function penalty(): HasOne
    {
        return $this->hasOne(Penalty::class);
    }

    public function dueAt()
    {
        return $this->booking->ends_at->copy()->addMinutes(self::RETURN_GRACE_MINUTES);
    }

}
