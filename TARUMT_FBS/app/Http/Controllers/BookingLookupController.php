<?php

namespace App\Http\Controllers;

use App\Services\BookingServiceClient;
use Illuminate\Http\Request;

class BookingLookupController extends Controller
{
    public function show(Request $request)
    {
        $request->validate(['bookingID' => ['nullable', 'integer', 'min:1']]);

        $bookingID = $request->query('bookingID');
        $booking = null;
        $message = null;

        if ($bookingID) {
            $booking = BookingServiceClient::details($bookingID);

            if (! $booking) {
                $message = BookingServiceClient::$message;
            }
        }

        return view('payment.booking-lookup', compact('bookingID', 'booking', 'message'));
    }
}
