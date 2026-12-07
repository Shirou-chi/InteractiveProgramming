<?php

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Services\BookingRules;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;

class FacilityServiceStubController extends Controller
{
    public function availability(Request $request)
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

        $facility = Facility::find($request->query('facilityID'));

        if (! $facility) {
            return $this->response(200, 'Facility Not Found', null, $requestID);
        }

        $role = $request->query('role');
        $date = Carbon::parse($request->query('date'));
        $price = BookingRules::priceFor($facility, $role, $date);

        if (! BookingRules::canBook($facility, $role) || $price === null) {
            return $this->response(200, 'Role Not Allowed', null, $requestID);
        }

        $from = $date->copy()->startOfDay();
        $to = $from->copy()->addDay();
        $bookings = BookingRules::bookingsBetween($facility, $from, $to);
        $closures = BookingRules::closuresBetween($facility, $from, $to);
        $opens = (int) substr($facility->opens_at, 0, 2);
        $closes = (int) substr($facility->closes_at, 0, 2);

        $slots = [];

        foreach ($facility->units()->with('facility')->where('is_active', true)->orderBy('id')->get() as $unit) {
            for ($hour = $opens; $hour < $closes; $hour++) {
                $startsAt = $from->copy()->setTime($hour, 0);
                $endsAt = $startsAt->copy()->addHour();
                $slot = BookingRules::slotState($unit, $startsAt, $endsAt, $bookings, $closures);

                $slots[] = [
                    'unitID' => $unit->id,
                    'unit' => $unit->name,
                    'startsAt' => $startsAt->format('Y-m-d H:i:s'),
                    'endsAt' => $endsAt->format('Y-m-d H:i:s'),
                    'available' => $slot['state'] === 'free',
                    'spotsLeft' => $facility->booking_mode === 'shared' ? $slot['left'] : null,
                    'reason' => $slot['state'] === 'free' ? null : $slot['label'],
                ];
            }
        }

        $closureList = [];

        foreach ($closures as $closure) {
            $closureList[] = [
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
            'date' => $date->toDateString(),
            'dayType' => $date->isWeekend() ? 'weekend' : 'weekday',
            'role' => $role,
            'price' => number_format((float) $price, 2, '.', ''),
            'slotMinutes' => 60,
            'slots' => $slots,
            'closures' => $closureList,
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
