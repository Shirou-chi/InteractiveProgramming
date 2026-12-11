<?php

/** Author: Low Jwen Siong (M3 Booking & Queue) */

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Services\BookingRules;
use Illuminate\Http\Request;

class BookingApiController extends Controller
{
    public function details(Request $request)
    {
        $requestID = $request->query('requestID');

        if (! $request->filled(['requestID', 'timeStamp', 'bookingID']) || filter_var($request->query('bookingID'), FILTER_VALIDATE_INT) === false) {
            return $this->response(400, 'Invalid Request', null, $requestID);
        }

        $booking = Booking::with('unit.facility')->find($request->query('bookingID'));

        if (! $booking) {
            return $this->response(200, 'Booking Not Found', null, $requestID);
        }

        $rate = BookingRules::priceFor($booking->unit->facility, $booking->booking_as, $booking->starts_at);
        $price = null;

        if ($rate !== null) {
            $price = number_format((float) $rate * $booking->totalHours(), 2, '.', '');
        }

        $data = [
            'bookingID' => $booking->id,
            'facility' => $booking->unit->facility->name,
            'unit' => $booking->unit->name,
            'startsAt' => $booking->starts_at->format('Y-m-d H:i:s'),
            'endsAt' => $booking->ends_at->format('Y-m-d H:i:s'),
            'status' => $booking->status,
            'players' => $booking->bookingParticipants()->count() + 1,
            'price' => $price,
        ];

        return $this->response(200, 'Booking Found', $data, $requestID);
    }

    public function noShows(Request $request)
    {
        $requestID = $request->query('requestID');

        if (! $request->filled(['requestID', 'timeStamp'])) {
            return $this->response(400, 'Invalid Request', null, $requestID);
        }

        if ($request->has('memberID') && filter_var($request->query('memberID'), FILTER_VALIDATE_INT) === false) {
            return $this->response(400, 'Invalid Request', null, $requestID);
        }

        $query = Booking::with('unit.facility')->where('status', 'no_show')->orderBy('starts_at');

        if ($request->has('memberID')) {
            $query->where('member_id', $request->query('memberID'));
        }

        $data = [];

        foreach ($query->get() as $booking) {
            $data[] = [
                'bookingID' => $booking->id,
                'memberID' => $booking->member_id,
                'facility' => $booking->unit->facility->name,
                'unit' => $booking->unit->name,
                'startsAt' => $booking->starts_at->format('Y-m-d H:i:s'),
                'markedAt' => $booking->updated_at->format('Y-m-d H:i:s'),
            ];
        }

        return $this->response(200, 'No-Shows Found', $data, $requestID);
    }

    private function response($status, $statusMessage, $data, $requestID)
    {
        $response['status'] = $status;
        $response['status_message'] = $statusMessage;
        $response['requestID'] = $requestID;
        $response['timeStamp'] = now()->format('Y-m-d H:i:s');
        $response['data'] = $data;

        return response()->json($response, $status);
    }
}
