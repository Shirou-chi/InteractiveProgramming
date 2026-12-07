<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Http\Request;

class NoShowServiceStubController extends Controller
{
    public function index(Request $request)
    {
        $requestID = $request->query('requestID');

        if (! $request->filled(['requestID', 'timeStamp']) || ($request->filled('memberID') && filter_var($request->query('memberID'), FILTER_VALIDATE_INT) === false)) {
            return $this->response(400, 'Invalid Request', null, $requestID);
        }

        $query = Booking::with('unit.facility')->where('status', 'no_show');

        if ($request->filled('memberID')) {
            $query->where('member_id', $request->query('memberID'));
        }

        $data = [];

        foreach ($query->orderBy('starts_at')->get() as $booking) {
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
