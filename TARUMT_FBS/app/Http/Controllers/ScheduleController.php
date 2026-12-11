<?php

/** Author: Ching Yong Le (M2 Facility & Schedule) */

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Patterns\Facility\FacilityTypeService;
use App\Services\AvailabilityService;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    public function index(Request $request)
    {
        $facilities = Facility::with('units')->orderBy('building')->orderBy('id')->get();
        $facility = $facilities->firstWhere('id', $request->integer('facility')) ?? $facilities->first();

        if (! $facility) {
            abort(404);
        }

        $creator = FacilityTypeService::creatorFor($facility);
        $slots = collect($creator->slotsFor($facility, today()->toDateString()))
            ->unique(fn ($slot) => $slot['starts_at']->format('H:i'));

        $data = [
            'facilities' => $facilities,
            'facility' => $facility,
            'bookingLabel' => $creator->bookingLabel(),
            'slots' => $slots,
        ];

        if ($request->ajax()) {
            return view('facility.admin.partials.schedule-content', $data);
        }

        return view('facility.admin.schedule', $data);
    }

    public function update(Request $request, Facility $facility)
    {
        $data = $request->validate([
            'opens_at' => ['required', 'date_format:H:i'],
            'closes_at' => ['required', 'date_format:H:i', 'after:opens_at'],
        ], [
            'closes_at.after' => 'Pick a closing time after the opening time.',
        ], [
            'opens_at' => 'opening time',
            'closes_at' => 'closing time',
        ]);

        $clashes = $this->bookingsOutside($facility, $data['opens_at'], $data['closes_at']);

        if ($clashes > 0) {
            return redirect()->route('facility.admin.schedule', ['facility' => $facility->id])
                ->withInput()
                ->with('error', $clashes . ' upcoming booking(s) fall outside these hours. Move or cancel them first.');
        }

        $facility->update($data);

        return redirect()->route('facility.admin.schedule', ['facility' => $facility->id])
            ->with('status', 'Opening hours for ' . $facility->name . ' saved.');
    }

    private function bookingsOutside(Facility $facility, string $opensAt, string $closesAt): int
    {
        $bookings = $facility->bookings()
            ->where('bookings.starts_at', '>', now())
            ->whereNotIn('bookings.status', AvailabilityService::NOT_TAKEN_STATUSES)
            ->get();

        return $bookings->filter(function ($booking) use ($opensAt, $closesAt) {
            return $booking->starts_at->format('H:i') < $opensAt || $booking->ends_at->format('H:i') > $closesAt;
        })->count();
    }
}
