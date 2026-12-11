<?php

/** Author: TAR UMT FBS team (M1-M4) */

namespace App\Services;

use App\Mail\BasicMail;
use App\Models\Booking;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class EmailService
{
    // Send one email using the shared template. Returns true if sent, false if it failed.
    public static function send($to, $subject, $message, $buttonText = null, $buttonUrl = null, array $options = [])
    {
        if (str_ends_with(strtolower((string) $to), '@example.test')) {
            return true;
        }

        try {
            Mail::to($to)->send(new BasicMail($subject, $message, $buttonText, $buttonUrl, $options));

            return true;
        } catch (\Throwable $e) {
            Log::error('Email failed: ' . $e->getMessage());

            return false;
        }
    }

    public static function bookingDetails(Booking $booking)
    {
        return [
            'Facility' => $booking->unit->facility->name,
            'Court' => $booking->unit->name,
            'Date' => $booking->dateText(),
            'Time' => $booking->starts_at->format('H:i') . '-' . $booking->ends_at->format('H:i'),
            'Where' => $booking->unit->facility->building . ', ' . $booking->unit->floor,
        ];
    }

    public static function bookingConfirmedOptions(Booking $booking)
    {
        $paid = (float) $booking->payments()->where('status', 'paid')->sum('amount');

        return [
            'heading' => 'Booking confirmed',
            'badge' => 'Confirmed',
            'badgeTone' => 'success',
            'details' => self::bookingDetails($booking) + ['Amount paid' => $paid > 0 ? 'RM' . number_format($paid, 2) : 'Free'],
            'reference' => self::bookingReference($booking),
            'buttonText' => 'View ticket',
        ];
    }

    public static function bookingReference(Booking $booking)
    {
        return 'BK-' . str_pad($booking->id, 5, '0', STR_PAD_LEFT);
    }
}
