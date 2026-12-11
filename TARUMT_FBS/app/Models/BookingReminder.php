<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookingReminder extends Model
{
    protected $fillable = ['booking_id', 'user_id', 'starts_at'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime'];
    }
}
