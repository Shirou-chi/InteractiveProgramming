<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingReminder;
use App\Observers\NotificationCenter;

class BookingReminderService
{
    public static function run(): int
    {
        $reminded = 0;
        $now = now();

        Booking::query()
            ->with(['member.user', 'unit.facility', 'bookingParticipants.member.user'])
            ->where('status', 'confirmed')
            ->whereNull('checked_in_at')
            ->where('starts_at', '>', $now)
            ->where('starts_at', '<=', $now->copy()->addHour())
            ->chunkById(100, function ($bookings) use (&$reminded): void {
                foreach ($bookings as $booking) {
                    // A booking may have been cancelled, checked in, or rescheduled after the scan.
                    if (! Booking::query()->whereKey($booking->id)
                        ->where('status', 'confirmed')
                        ->whereNull('checked_in_at')
                        ->where('starts_at', $booking->starts_at)
                        ->where('starts_at', '>', now())
                        ->exists()) {
                        continue;
                    }

                    $users = collect([$booking->member->user])
                        ->concat($booking->bookingParticipants->map(fn ($participant) => $participant->member->user))
                        ->filter()
                        ->unique('id');

                    foreach ($users as $user) {
                        // The unique key also allows a fresh reminder if the booking is rescheduled.
                        $reminder = BookingReminder::query()->firstOrCreate([
                            'booking_id' => $booking->id,
                            'user_id' => $user->id,
                            'starts_at' => $booking->starts_at,
                        ]);

                        if (! $reminder->wasRecentlyCreated) {
                            continue;
                        }

                        $message = 'Your booking at '.$booking->unit->facility->name.' '.$booking->unit->name
                            .' starts on '.$booking->starts_at->format('D j M, H:i')
                            .'. Show the QR code at the counter within 15 minutes of the start time.';

                        NotificationCenter::send($user, 'booking_reminder', $message, route('booking.my-bookings'), [
                            'heading' => 'Your booking starts soon',
                            'badge' => 'Starting soon',
                            'badgeTone' => 'info',
                            'details' => EmailService::bookingDetails($booking),
                            'reference' => EmailService::bookingReference($booking),
                            'buttonText' => 'View booking',
                            'emailSubject' => 'TAR UMT FBS: Your booking starts soon',
                        ]);

                        $reminded++;
                    }
                }
            });

        return $reminded;
    }
}
