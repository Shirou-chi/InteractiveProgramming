<?php

/** Author: Low Jwen Siong (M3 Booking & Queue) */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OpenMatch extends Model
{
    protected $fillable = [
        'booking_id',
        'status',
        'target_pax',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
