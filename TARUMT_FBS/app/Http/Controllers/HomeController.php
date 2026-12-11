<?php

/** Author: TAR UMT FBS team (M1-M4) */

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Services\BookingRules;
use App\Services\OpenMatchSeats;
use App\Services\PenaltyService;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $member = $user->member;

        $bookings = $member->bookings()
            ->with('unit.facility', 'payments.shares', 'openMatch')
            ->whereNull('purpose')
            ->whereNotIn('status', ['cancelled', 'no_show', 'rejected'])
            ->where('ends_at', '>', now())
            ->orderBy('starts_at')
            ->get();

        $unpaid = [];

        foreach ($bookings as $booking) {
            if ($booking->status !== 'pending' || $booking->payments->where('status', 'paid')->isNotEmpty()) {
                continue;
            }

            $pending = $booking->payments->where('status', 'pending')->first();
            $payBy = $pending?->due_at ?? $booking->created_at->copy()->addMinutes(BookingRules::PENDING_HOLD_MINUTES);

            if ($pending && $booking->openMatch && $pending->shares->where('member_id', $booking->member_id)->where('status', 'pending')->isNotEmpty() && $booking->isHeldOpenMatch()) {
                $payBy = $pending->due_at->copy()->addHours(OpenMatchSeats::REST_HOURS);
            }

            if ($payBy->isPast()) {
                continue;
            }

            $unpaid[$booking->id] = [
                'booking' => $booking,
                'by' => $payBy,
                'url' => $pending && $pending->shares->isNotEmpty()
                    ? route('payment.split-status', ['payment' => $pending->id])
                    : route('payment.checkout', ['booking' => $booking->id]),
            ];
        }

        $bookings = $bookings->filter(fn ($booking) => $booking->status !== 'pending' || isset($unpaid[$booking->id]) || $booking->payments->where('status', 'paid')->isNotEmpty())
            ->take(3)
            ->values();

        $shares = $member->paymentShares()
            ->with('payment.booking.unit.facility', 'payment.booking.member.user')
            ->where('status', 'pending')
            ->whereHas('payment', function ($query) {
                $query->where('status', 'pending')
                    ->where(function ($query) {
                        $query->whereNull('due_at')->orWhere('due_at', '>', now());
                    })
                    ->whereHas('booking', function ($query) {
                        $query->where('status', '!=', 'cancelled');
                    });
            })
            ->get();

        $notifications = $user->notifications()
            ->whereNull('read_at')
            ->latest()
            ->latest('id')
            ->limit(5)
            ->get();

        $facilities = Facility::with('units')->orderBy('id')->limit(4)->get();

        return view('shared.home', [
            'bookings' => $bookings,
            'unpaid' => $unpaid,
            'shares' => $shares,
            'notifications' => $notifications,
            'ban' => PenaltyService::activeBan($member),
            'facilities' => $facilities,
        ]);
    }
}
