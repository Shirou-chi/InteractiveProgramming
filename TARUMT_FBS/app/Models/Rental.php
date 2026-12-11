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

    const LATE_FEE = 10.00;

    const DAMAGE_TIMES_PRICE = 5;

    const RETURN_GRACE_MINUTES = 15;

    protected $fillable = [
        'booking_id',
        'equipment_id',
        'payment_id',
        'quantity',
        'unit_price',
        'return_status',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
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
                $query->where('status', 'paid')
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

    public function penaltyAmount(): float
    {
        if ($this->return_status === 'late') {
            return self::LATE_FEE;
        }

        return $this->equipment->rental_price * $this->quantity * self::DAMAGE_TIMES_PRICE;
    }

    public function savePenalty(): ?Penalty
    {
        $penalty = Penalty::where('rental_id', $this->id)->lockForUpdate()->first();

        if ($penalty && $penalty->status !== 'active') {
            return null;
        }

        $penalty = $penalty ?: new Penalty(['rental_id' => $this->id]);
        $penalty->fill([
            'member_id' => $this->booking->member_id,
            'amount' => $this->penaltyAmount(),
            'reason' => ucfirst($this->return_status) . ' equipment return: ' . $this->quantity . ' x ' . $this->equipment->name,
            'type' => 'fine',
            'status' => 'active',
        ]);
        $penalty->save();

        return $penalty;
    }
}
