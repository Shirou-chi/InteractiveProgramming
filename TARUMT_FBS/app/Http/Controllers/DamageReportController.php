<?php

/** Author: Ching Yong Le (M2 Facility & Schedule) */

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\DamageReport;
use App\Models\Facility;
use App\Models\Member;
use App\Services\AvailabilityService;
use App\Services\PhotoUpload;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DamageReportController extends Controller
{
    const MODES = ['booking', 'spotted'];

    public function create(Request $request)
    {
        $member = $this->member();
        $facilities = Facility::with('units')->orderBy('building')->orderBy('id')->get();
        $bookings = $this->recentBookings($member);
        $mode = $request->query('mode');

        if (! in_array($mode, self::MODES, true)) {
            $mode = $bookings->isEmpty() || $request->filled('facility') ? 'spotted' : 'booking';
        }

        return view('facility.report-damage', [
            'facilities' => $facilities,
            'facilityId' => $facilities->firstWhere('id', $request->integer('facility'))?->id,
            'bookings' => $bookings,
            'bookingId' => $bookings->firstWhere('id', $request->integer('booking'))?->id,
            'mode' => $mode,
            'reports' => $member->damageReports()->with('unit.facility')->latest()->take(5)->get(),
        ]);
    }

    public function store(Request $request)
    {
        $member = $this->member();

        $data = $request->validate([
            'mode' => ['required', Rule::in(self::MODES)],
            'booking_id' => ['exclude_unless:mode,booking', 'required', 'integer'],
            'facility_id' => ['exclude_unless:mode,spotted', 'required', 'integer', 'exists:facilities,id'],
            'unit_id' => ['exclude_unless:mode,spotted', 'required', 'integer', Rule::exists('units', 'id')->where('facility_id', $request->integer('facility_id'))],
            'description' => ['required', 'string', 'max:255'],
            'photo' => PhotoUpload::rules(),
        ], [
            'mode.required' => 'Pick how you want to report.',
            'booking_id.required' => 'Pick one of your bookings.',
            'facility_id.required' => 'Pick a facility.',
            'unit_id.required' => 'Pick a unit.',
            'unit_id.exists' => 'Pick a unit that belongs to the chosen facility.',
            'description.required' => 'Describe the damage.',
        ], [
            'booking_id' => 'booking',
            'facility_id' => 'facility',
            'unit_id' => 'unit',
            'description' => 'description of the damage',
        ]);

        if ($data['mode'] === 'booking') {
            $unitId = $this->ownBooking($member, $data['booking_id'])->unit_id;
        } else {
            $unitId = $data['unit_id'];
        }

        $photo = null;

        if ($request->hasFile('photo')) {
            $photo = PhotoUpload::store($request->file('photo'), 'damage-photos');
        }

        DamageReport::create([
            'unit_id' => $unitId,
            'reported_by' => $member->user_id,
            'description' => $data['description'],
            'status' => DamageReport::OPEN,
            'photo' => $photo,
        ]);

        return redirect()->route('facility.report-damage')->with('status', 'Report submitted. It is pending admin review. The unit remains bookable until the report is confirmed.');
    }

    private function recentBookings(Member $member)
    {
        return AvailabilityService::onlyTaken($member->bookings())
            ->with('unit.facility')
            ->where('ends_at', '>', now()->subDays(7))
            ->orderBy('starts_at')
            ->get();
    }

    private function ownBooking(Member $member, int $bookingId): Booking
    {
        $booking = Booking::find($bookingId);

        if ($booking !== null && $booking->member_id != $member->user_id) {
            abort(403);
        }

        $booking = $this->recentBookings($member)->firstWhere('id', $bookingId);

        if ($booking === null) {
            throw ValidationException::withMessages(['booking_id' => 'Pick one of your recent or upcoming bookings.']);
        }

        return $booking;
    }

    private function member(): Member
    {
        $member = Member::current();

        if (! $member) {
            abort(403);
        }

        return $member;
    }
}
