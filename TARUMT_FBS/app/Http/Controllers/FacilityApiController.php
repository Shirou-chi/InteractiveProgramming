<?php

/** Author: Ching Yong Le (M2 Facility & Schedule) */

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Patterns\Facility\FacilityTypeService;
use App\Services\AvailabilityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class FacilityApiController extends Controller
{
    public function getAvailability(Request $request)
    {
        $requestID = $request->query('requestID');

        $validator = Validator::make($request->query(), [
            'requestID' => 'required|string',
            'timeStamp' => 'required|string',
            'facilityID' => 'required|integer',
            'date' => 'required|date_format:Y-m-d',
            'role' => 'required|in:student,staff,alumni,public',
        ]);

        if ($validator->fails()) {
            return $this->response(400, 'Invalid Request', null, $requestID);
        }

        $facility = Facility::with(['units', 'prices'])->find($request->query('facilityID'));

        if (! $facility) {
            return $this->response(200, 'Facility Not Found', null, $requestID);
        }

        if (! $facility->is_active) {
            return $this->response(200, 'Facility Inactive', null, $requestID);
        }

        $date = $request->query('date');
        $role = $request->query('role');
        $dayType = AvailabilityService::dayType($date);
        $price = AvailabilityService::priceFor($facility, $role, $dayType);

        if ($price === null) {
            return $this->response(200, 'Role Not Allowed', null, $requestID);
        }

        $closures = [];

        foreach (AvailabilityService::closuresFor($facility, $date) as $closure) {
            $closures[] = [
                'unit' => $closure->unit?->name,
                'reason' => $closure->reason,
                'startsAt' => $closure->starts_at->format('Y-m-d H:i:s'),
                'endsAt' => $closure->ends_at->format('Y-m-d H:i:s'),
            ];
        }

        $data = [
            'facilityID' => $facility->id,
            'facility' => $facility->name,
            'bookingMode' => $facility->booking_mode,
            'date' => $date,
            'dayType' => $dayType,
            'role' => $role,
            'price' => $price,
            'slotMinutes' => FacilityTypeService::creatorFor($facility)->slotMinutes(),
            'slots' => AvailabilityService::slotsFor($facility, $date),
            'closures' => $closures,
        ];

        return $this->response(200, 'Availability Found', $data, $requestID);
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
