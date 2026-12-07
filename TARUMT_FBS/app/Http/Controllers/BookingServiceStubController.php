<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Http\Request;

class BookingServiceStubController extends Controller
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

        $data = [
            'bookingID' => $booking->id,
            'facility' => $booking->unit->facility->name,
            'unit' => $booking->unit->name,
            'startsAt' => $booking->starts_at->format('Y-m-d H:i:s'),
            'endsAt' => $booking->ends_at->format('Y-m-d H:i:s'),
            'status' => $booking->status,
        ];

        return $this->response(200, 'Booking Found', $data, $requestID);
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
