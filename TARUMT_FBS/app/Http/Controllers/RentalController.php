<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Equipment;
use App\Models\Member;
use App\Models\Rental;
use App\Services\AvailabilityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RentalController extends Controller
{
    public function index(Request $request)
    {
        $member = $this->member();
        $bookings = $member->bookings()->with('unit.facility')
            ->whereNotIn('status', AvailabilityService::NOT_TAKEN_STATUSES)
            ->where('starts_at', '>', now())
            ->orderBy('starts_at')
            ->get();

        $booking = $bookings->first();

        if ($request->filled('booking')) {
            $booking = $this->ownBooking($member, $request->integer('booking'));
        }

        $items = [];

        if ($booking) {
            foreach ($booking->unit->facility->equipment()->orderBy('name')->get() as $equipment) {
                $items[] = ['equipment' => $equipment, 'left' => $equipment->availableFor($booking)];
            }

            $booking->load('rentals.equipment');
        }

        return view('facility.equipment', [
            'booking' => $booking,
            'bookings' => $bookings,
            'items' => $items,
        ]);
    }

    public function store(Request $request)
    {
        $member = $this->member();

        $data = $request->validate([
            'booking_id' => ['required', 'integer'],
            'qty' => ['required', 'array'],
            'qty.*' => ['required', 'integer', 'min:0', 'max:999'],
        ]);

        $booking = $this->ownBooking($member, $data['booking_id']);
        $quantities = array_filter($data['qty']);

        if ($booking->starts_at->lte(now()) || in_array($booking->status, AvailabilityService::NOT_TAKEN_STATUSES)) {
            throw ValidationException::withMessages(['booking_id' => 'You can only add extras to an upcoming booking.']);
        }

        if (empty($quantities)) {
            throw ValidationException::withMessages(['qty' => 'Pick at least one item.']);
        }

        DB::transaction(function () use ($booking, $quantities) {
            foreach ($quantities as $equipmentId => $quantity) {
                $this->rent($booking, $equipmentId, $quantity);
            }
        });

        return redirect()->route('facility.equipment', ['booking' => $booking->id])
            ->with('status', 'Added ' . array_sum($quantities) . ' ' . (array_sum($quantities) === 1 ? 'item' : 'items') . ' to your booking.');
    }

    private function rent(Booking $booking, $equipmentId, int $quantity): void
    {
        $equipment = Equipment::where('facility_id', $booking->unit->facility_id)
            ->lockForUpdate()
            ->find($equipmentId);

        if (! $equipment) {
            throw ValidationException::withMessages(['qty' => 'Pick equipment from this facility.']);
        }

        $left = $equipment->availableFor($booking);

        if ($quantity > $left) {
            throw ValidationException::withMessages(['qty.' . $equipment->id => 'Only ' . $left . ' ' . $equipment->name . ' left for this time.']);
        }

        Rental::create([
            'booking_id' => $booking->id,
            'equipment_id' => $equipment->id,
            'quantity' => $quantity,
        ]);
    }

    private function ownBooking(Member $member, int $bookingId): Booking
    {
        $booking = Booking::with('unit.facility')->findOrFail($bookingId);

        if ($booking->member_id != $member->user_id) {
            abort(403);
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
