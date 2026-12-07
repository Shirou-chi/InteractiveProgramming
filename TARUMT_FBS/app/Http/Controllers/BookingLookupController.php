<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class BookingLookupController extends Controller
{
    public function show(Request $request)
    {
        $request->validate(['bookingID' => ['nullable', 'integer', 'min:1']]);

        $bookingID = $request->query('bookingID');
        $booking = null;
        $message = null;

        if ($bookingID) {
            $url = config('services.booking_service.url') ?: rtrim(config('app.url'), '/') . '/api/stub/booking-details';

            try {
                $result = Http::timeout(5)->get($url, [
                    'requestID' => 'M4-' . Str::uuid(),
                    'timeStamp' => now()->format('Y-m-d H:i:s'),
                    'bookingID' => $bookingID,
                ])->json();
            } catch (ConnectionException $e) {
                $result = null;
            }

            if (! isset($result['status_message'])) {
                $message = 'Booking service unavailable';
            } elseif (empty($result['data'])) {
                $message = $result['status_message'];
            } elseif (! is_array($result['data'])) {
                $message = 'Booking service unavailable';
            } else {
                $booking = $result['data'];
            }
        }

        return view('payment.booking-lookup', compact('bookingID', 'booking', 'message'));
    }
}
