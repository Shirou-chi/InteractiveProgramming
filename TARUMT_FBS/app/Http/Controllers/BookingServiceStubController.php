<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Price;
use Illuminate\Http\Request;

// Stub of M3's booking details service. Replaced when M3 publishes the real one.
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

        $dayType = $booking->starts_at->isWeekend() ? 'weekend' : 'weekday';
        $price = Price::where('facility_id', $booking->unit->facility_id)
            ->where('role', $booking->booking_as)
            ->where('day_type', $dayType)
            ->first();

        $basePrice = null;

        if ($price) {
            $basePrice = number_format((float) $price->amount * $booking->starts_at->diffInHours($booking->ends_at), 2, '.', '');
        }

        $data = [
            'bookingID' => $booking->id,
            'facility' => $booking->unit->facility->name,
            'unit' => $booking->unit->name,
            'startsAt' => $booking->starts_at->format('Y-m-d H:i:s'),
            'endsAt' => $booking->ends_at->format('Y-m-d H:i:s'),
            'status' => $booking->status,
            'players' => $booking->bookingParticipants()->count() + 1,
            'price' => $basePrice,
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
