<?php

namespace App\Services;

use App\Models\Booking;
use App\Observers\NotificationCenter;
use App\States\BookingContext;
use Illuminate\Support\Facades\DB;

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

    public static function markAll($withEvents = true)
    {
        $marked = [];

        foreach (self::lateBookings($withEvents)->with('member.user', 'unit.facility')->get() as $booking) {
            if (self::mark($booking)) {
                $marked[] = $booking;
            }
        }

        foreach ($marked as $booking) {
            self::tell($booking);
        }

        return count($marked);
    }

    private static function mark(Booking $booking)
    {
        return DB::transaction(function () use ($booking) {
            $fresh = Booking::lockForUpdate()->find($booking->id);

            if (! $fresh || $fresh->status !== 'confirmed' || $fresh->checked_in_at || $fresh->starts_at->gte(now()->subMinutes(self::LATE_MINUTES))) {
                return false;
            }

            (new BookingContext($fresh))->markNoShow();

            return true;
        });
    }

    private static function tell(Booking $booking)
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
