<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    protected $fillable = [
        'user_id',
        'message',
        'read_at',
        'type',
        'action_url',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    public function link()
    {
        if ($this->action_url) {
            return $this->action_url;
        }

        $pages = [
            'booking_reminder' => 'booking.my-bookings',
            'event_decision' => 'booking.event-status',
            'open_match' => 'booking.open-match',
            'split_request' => 'payment.history',
            'ban' => 'member.penalty',
            'account' => 'member.profile',
        ];

        return isset($pages[$this->type]) ? route($pages[$this->type]) : null;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
