<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class BookingServiceClient
{
    // Message to show when details() returns null
    public static $message = null;

    // Ask the booking details service (M3) about one booking. Returns the data array, or null.
    public static function details($bookingId)
    {
        $url = config('services.booking_service.url') ?: rtrim(config('app.url'), '/') . '/api/stub/booking-details';
        self::$message = 'Booking service unavailable';

        try {
            $response = Http::timeout(5)->get($url, [
                'requestID' => 'M4-' . Str::uuid(),
                'timeStamp' => now()->format('Y-m-d H:i:s'),
                'bookingID' => $bookingId,
            ]);
        } catch (ConnectionException $e) {
            return null;
        }

        $result = $response->json();

        if (! isset($result['status_message'])) {
            return null;
        }

        if (empty($result['data'])) {
            self::$message = $result['status_message'];

            return null;
        }

        if ($response->status() != 200 || ! is_array($result['data'])) {
            return null;
        }

        return $result['data'];
    }
}
