<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Rental extends Model
{
    const RETURN_STATUSES = ['returned', 'late', 'damaged'];

    const LATE_FEE = 10.00;

    const DAMAGE_TIMES_PRICE = 5;

    const RETURN_GRACE_MINUTES = 15;

    protected $fillable = [
        'booking_id',
        'equipment_id',
        'quantity',
        'return_status',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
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
