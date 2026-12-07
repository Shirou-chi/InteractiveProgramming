<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Closure;
use App\Models\Facility;
use App\Observers\NotificationCenter;
use App\Services\AvailabilityService;
use App\Services\RefundService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ClosureController extends Controller
{
    public function index()
    {
        $closures = Closure::with('facility', 'unit')
            ->where('ends_at', '>=', now())
            ->orderBy('starts_at')
            ->get();

        $facilities = Facility::with('units')->orderBy('building')->orderBy('id')->get();

        return view('facility.admin.closures', compact('closures', 'facilities'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'facility_id' => ['required', 'integer', 'exists:facilities,id'],
            'unit_id' => ['nullable', 'integer', Rule::exists('units', 'id')->where('facility_id', $request->integer('facility_id'))],
            'reason' => ['required', 'string', 'max:255'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ], [
            'unit_id.exists' => 'Pick a unit that belongs to the chosen facility.',
        ]);

        [$bookings, $refunds] = DB::transaction(function () use ($data) {
            $closure = Closure::create($data);
            $reason = 'Facility closed: ' . $closure->reason;
            $refunds = 0;

            $bookings = AvailabilityService::onlyTaken(Booking::with('member.user', 'unit.facility'))
                ->whereHas('unit', fn ($query) => $query->where('facility_id', $closure->facility_id))
                ->when($closure->unit_id, fn ($query) => $query->where('unit_id', $closure->unit_id))
                ->where('starts_at', '<', $closure->ends_at)
                ->where('ends_at', '>', $closure->starts_at)
                ->where('starts_at', '>', now())
                ->lockForUpdate()
                ->get();

            foreach ($bookings as $booking) {
                RefundService::refundBooking($booking, $reason);
                $booking->update(['status' => 'cancelled']);

                if ($booking->payments()->whereHas('refunds', fn ($query) => $query->whereIn('status', ['pending', 'approved']))->exists()) {
                    $refunds++;
                }
            }

            return [$bookings, $refunds];
        });

        foreach ($bookings as $booking) {
            NotificationCenter::send(
                $booking->member->user,
                'booking_reminder',
                'Your booking at ' . $booking->unit->facility->name . ' ' . $booking->unit->name . ' on ' . $booking->starts_at->format('D j M, H:i') . ' is cancelled. Facility closed: ' . $data['reason'],
                route('booking.my-bookings')
            );
        }

        $status = 'Closure added.';

        if ($bookings->isNotEmpty()) {
            $status .= ' ' . $bookings->count() . ' ' . Str::plural('booking', $bookings->count()) . ' cancelled, ' . $refunds . ' ' . Str::plural('refund', $refunds) . ' started.';
        }

        return redirect()->route('facility.admin.closures')->with('status', $status);
    }

    public function destroy(Closure $closure)
    {
        $closure->delete();

        return redirect()->route('facility.admin.closures')->with('status', 'Closure removed.');
    }
}
