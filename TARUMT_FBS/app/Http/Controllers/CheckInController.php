<?php

/** Author: Low Jwen Siong (M3 Booking & Queue) */

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Services\NoShowMarker;
use App\Services\NoShowProcessor;
use App\States\BookingContext;
use App\States\BookingStateException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckInController extends Controller
{
    const WINDOW_MINUTES = NoShowProcessor::CHECK_IN_GRACE_MINUTES;


    public function index()
    {
        $this->admin();

        $today = $this->todayBookings();

        $checkedIn = Booking::with('member.user', 'unit.facility', 'bookingParticipants')->find(session('checked_in'));
        $lateCount = NoShowMarker::lateBookings()->count();
        $noShows = Booking::with('member.user', 'unit.facility', 'penalty')
            ->where('status', 'no_show')
            ->orderByDesc('starts_at')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'no_show_page')
            ->withQueryString();

        return view('booking.admin.check-in', compact('today', 'checkedIn', 'lateCount', 'noShows'));
    }

    public function todayList()
    {
        $this->admin();

        $today = $this->todayBookings();
        $lateCount = NoShowMarker::lateBookings()->count();

        return response()->json([
            'html' => view('booking.admin.partials.check-in-today', compact('today', 'lateCount'))->render(),
            'total' => $today->total(),
            'late' => $lateCount,
        ]);
    }

    public function store(Request $request)
    {
        $this->admin();

        $data = $request->validate([
            'qr_token' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9-]+$/'],
        ], [
            'qr_token.regex' => 'No booking matches this code.',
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

        $closes = $booking->starts_at->copy()->addMinutes(self::WINDOW_MINUTES);
        $day = $booking->starts_at->format('D j M, H:i');

        if (now()->lt($booking->starts_at)) {
            return back()->withInput()->withErrors(['qr_token' => 'Too early: ' . $this->code($booking) . ' starts ' . $day . '. Check-in opens at ' . $booking->starts_at->format('H:i') . ' and closes at ' . $closes->format('H:i') . '.']);
        }

        if (now()->gt($closes)) {
            return back()->withInput()->withErrors(['qr_token' => 'Too late: ' . $this->code($booking) . ' started ' . $day . '. Check-in closed at ' . $closes->format('H:i') . '.']);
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

        $result = NoShowProcessor::run(includePast: true);

        return redirect()->route('booking.admin.check-in')->with('status',
            'Marked '.$result['marked'].' '.Str::plural('booking', $result['marked']).' as no-show and created '
            .$result['banned'].' '.Str::plural('booking ban', $result['banned']).'.');
    }

    private function todayBookings()
    {
        return Booking::with('member.user', 'unit.facility')
            ->whereDate('starts_at', today())
            ->where('status', '!=', 'cancelled')
            ->orderBy('starts_at')
            ->orderBy('id')
            ->paginate(5)
            ->withPath(route('booking.admin.check-in'))
            ->withQueryString();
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
