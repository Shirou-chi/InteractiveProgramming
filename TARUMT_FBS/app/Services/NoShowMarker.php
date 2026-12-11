<?php

/** Author: Low Jwen Siong (M3 Booking & Queue) */

namespace App\Services;

use App\Models\Booking;
use App\Observers\NotificationCenter;

class NoShowMarker
{
    const LATE_MINUTES = 15;

    public static function lateBookings($withEvents = true)
    {
        return Booking::where('status', 'confirmed')
            ->whereNull('checked_in_at')
            ->where('starts_at', '<', now()->subMinutes(self::LATE_MINUTES))
            ->when(! $withEvents, fn ($query) => $query->whereNull('purpose'));
    }

    public static function tell(Booking $booking)
    {
        NotificationCenter::send(
            $booking->member->user,
            'ban',
            'You missed your booking at ' . $booking->unit->facility->name . ' ' . $booking->unit->name . ' on ' . $booking->starts_at->format('D j M, H:i') . '. A no-show can lead to a booking ban.',
            route('booking.my-bookings', ['filter' => 'past']),
            [
                'heading' => 'Missed booking',
                'badge' => 'No-show',
                'badgeTone' => 'warning',
                'details' => EmailService::bookingDetails($booking),
                'reference' => EmailService::bookingReference($booking),
                'buttonText' => 'See my bookings',
            ]
        );
    }
}
