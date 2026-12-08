<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Observers\NotificationCenter;
use App\States\BookingContext;
use App\States\BookingStateException;
use App\Support\AdminFacilityAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckInController extends Controller
{
    const WINDOW_MINUTES = 15;

    public function index()
    {
        $this->admin();

        $today = AdminFacilityAccess::scopeThroughUnit(Booking::with('member.user', 'unit.facility'))
            ->whereDate('starts_at', today())
            ->where('status', '!=', 'cancelled')
            ->orderBy('starts_at')
            ->get();

        $checkedIn = AdminFacilityAccess::scopeThroughUnit(Booking::with('member.user', 'unit.facility', 'bookingParticipants'))->find(session('checked_in'));
        $lateCount = $this->lateBookings()->count();

        return view('booking.admin.check-in', compact('today', 'checkedIn', 'lateCount'));
    }

    public function store(Request $request)
    {
        $this->admin();

        $data = $request->validate([
            'qr_token' => ['required', 'string', 'max:64'],
        ]);

        $code = trim($data['qr_token']);

        if (preg_match('/^BK-?(\d+)$/i', $code, $found)) {
            $booking = Booking::find((int) $found[1]);
        } else {
            $booking = Booking::where('qr_token', $code)->first();
        }

        if (! $booking) {
            return back()->withInput()->withErrors(['qr_token' => 'No booking matches this code.']);
        }

        AdminFacilityAccess::authorize($booking->unit->facility_id);

        $opens = $booking->starts_at->copy()->subMinutes(self::WINDOW_MINUTES);
        $closes = $booking->starts_at->copy()->addMinutes(self::WINDOW_MINUTES);

        if (now()->lt($opens) || now()->gt($closes)) {
            return back()->withInput()->withErrors(['qr_token' => 'Wrong time: ' . $this->code($booking) . ' is for ' . $booking->starts_at->format('D j M, H:i') . '. Check-in opens 15 minutes before the start and closes 15 minutes after.']);
        }

        try {
            DB::transaction(function () use ($booking) {
                $fresh = Booking::lockForUpdate()->find($booking->id);
                (new BookingContext($fresh))->checkIn();
            });
        } catch (BookingStateException $e) {
            return back()->withInput()->withErrors(['qr_token' => $e->getMessage()]);
        }

        return redirect()->route('booking.admin.check-in')->with('checked_in', $booking->id);
    }

    public function noShows()
    {
        $this->admin();

        $late = $this->lateBookings()->with('member.user', 'unit.facility')->get();

        $marked = [];

        foreach ($late as $booking) {
            try {
                DB::transaction(function () use ($booking) {
                    $fresh = Booking::lockForUpdate()->find($booking->id);
                    (new BookingContext($fresh))->markNoShow();
                });
            } catch (BookingStateException $e) {
                continue;
            }

            $marked[] = $booking;
        }

        foreach ($marked as $booking) {
            NotificationCenter::send(
                $booking->member->user,
                'ban',
                'You missed your booking at ' . $booking->unit->facility->name . ' ' . $booking->unit->name . ' on ' . $booking->starts_at->format('D j M, H:i') . '. A no-show can lead to a booking ban.',
                route('booking.my-bookings', ['filter' => 'past'])
            );
        }

        return redirect()->route('booking.admin.check-in')->with('status', 'Marked ' . count($marked) . ' ' . Str::plural('booking', count($marked)) . ' as no-show.');
    }

    private function lateBookings()
    {
        return AdminFacilityAccess::scopeThroughUnit(Booking::where('status', 'confirmed'))
            ->whereNull('checked_in_at')
            ->where('starts_at', '<', now()->subMinutes(self::WINDOW_MINUTES));
    }

    private function code(Booking $booking)
    {
        return 'BK-' . str_pad($booking->id, 5, '0', STR_PAD_LEFT);
    }

    private function admin()
    {
        $admin = auth()->user()?->admin;

        if (! $admin) {
            abort(404);
        }

        return $admin;
    }
}
