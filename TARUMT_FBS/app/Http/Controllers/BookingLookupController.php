<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Member;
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

        if ($bookingID && ! $this->canSee($bookingID)) {
            $message = 'No booking found';
        } elseif ($bookingID) {
            $booking = BookingServiceClient::details($bookingID);

            if (! $booking) {
                $message = BookingServiceClient::$message;
            }
        }

        return view('payment.booking-lookup', compact('bookingID', 'booking', 'message'));
    }

    private function canSee($bookingID)
    {
        if (Admin::current()) {
            return true;
        }

        $member = Member::current();

        return $member->bookings()->where('id', $bookingID)->exists()
            || $member->bookingParticipants()->where('booking_id', $bookingID)->exists();
    }
}
