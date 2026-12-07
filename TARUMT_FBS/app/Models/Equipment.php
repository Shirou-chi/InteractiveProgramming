<?php

namespace App\Models;

use App\Services\AvailabilityService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Equipment extends Model
{
    protected $table = 'equipment';

    protected $fillable = [
        'facility_id',
        'name',
        'stock',
        'rental_price',
    ];

    protected function casts(): array
    {
        return [
            'rental_price' => 'decimal:2',
        ];
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function rentals(): HasMany
    {
        return $this->hasMany(Rental::class);
    }

    public function availableFor(Booking $booking): int
    {
        $rented = $this->rentedQuantity(function ($query) use ($booking) {
            $query->where('starts_at', '<', $booking->ends_at)->where('ends_at', '>', $booking->starts_at);
        });

        return max(0, $this->stock - $rented);
    }

    public function freeNow(): int
    {
        $rented = $this->rentedQuantity(function ($query) {
            $query->where('starts_at', '<=', now());
        });

        return max(0, $this->stock - $rented);
    }

    private function rentedQuantity($bookingFilter): int
    {
        return (int) $this->rentals()
            ->whereNull('return_status')
            ->whereHas('booking', function ($query) use ($bookingFilter) {
                $query->whereNotIn('status', AvailabilityService::NOT_TAKEN_STATUSES);
                $bookingFilter($query);
            })
            ->sum('quantity');
    }
}
