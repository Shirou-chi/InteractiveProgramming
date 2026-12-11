<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

namespace App\Services;

use App\Models\Booking;
use App\Observers\NotificationCenter;
use Illuminate\Support\Carbon;

class BookingChangeNotifier
{
    public static function cancelled(Booking $booking): void
    {
        $booking->loadMissing('member.user', 'unit.facility');

        $message = $booking->member->user->name.' cancelled your booking at '
            .$booking->unit->facility->name.' '.$booking->unit->name.' on '
            .$booking->starts_at->format('D j M, H:i').'.';

        self::notifyParticipants($booking, $message, route('booking.my-bookings', ['filter' => 'cancelled']), [
            'emailSubject' => 'TAR UMT FBS: Booking cancelled',
            'heading' => 'Booking cancelled',
            'badge' => 'Cancelled',
            'badgeTone' => 'danger',
            'buttonText' => 'View my bookings',
        ]);
    }

    public static function rescheduled(Booking $booking, Carbon $previousStart): void
    {
        $booking->loadMissing('member.user', 'unit.facility');

        $message = $booking->member->user->name.' rescheduled your booking at '
            .$booking->unit->facility->name.' '.$booking->unit->name.' from '
            .$previousStart->format('D j M, H:i').' to '.$booking->starts_at->format('D j M, H:i').'.';

        self::notifyParticipants($booking, $message, route('booking.show-ticket', ['booking' => $booking->id]), [
            'emailSubject' => 'TAR UMT FBS: Booking rescheduled',
            'heading' => 'Booking time changed',
            'badge' => 'Rescheduled',
            'badgeTone' => 'info',
            'buttonText' => 'View updated booking',
        ]);
    }

    public static function facilityClosed(Booking $booking, string $reason): void
    {
        $booking->loadMissing('unit.facility');

        $message = 'Your booking at '.$booking->unit->facility->name.' '.$booking->unit->name
            .' on '.$booking->starts_at->format('D j M, H:i')
            .' was cancelled because the facility closed. Reason: '.$reason;

        self::notifyParticipants($booking, $message, route('booking.my-bookings', ['filter' => 'cancelled']), [
            'emailSubject' => 'TAR UMT FBS: Booking cancelled due to a facility closure',
            'heading' => 'Booking cancelled',
            'badge' => 'Facility closure',
            'badgeTone' => 'warning',
            'details' => EmailService::bookingDetails($booking) + ['Closure reason' => $reason],
            'buttonText' => 'View my bookings',
        ]);
    }

    private static function notifyParticipants(Booking $booking, string $message, string $link, array $options): void
    {
        $options += [
            'forceEmail' => true,
            'details' => EmailService::bookingDetails($booking),
            'reference' => EmailService::bookingReference($booking),
        ];

        $users = $booking->bookingParticipants()->with('member.user')->get()
            ->map(fn ($participant) => $participant->member->user)
            ->filter()
            ->reject(fn ($user) => $user->id === $booking->member_id)
            ->unique('id');

        foreach ($users as $user) {
            try {
                NotificationCenter::send($user, 'booking_reminder', $message, $link, $options);
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }
}
