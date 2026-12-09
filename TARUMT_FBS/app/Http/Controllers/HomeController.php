<?php

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Services\PenaltyService;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $member = $user->member;

        $bookings = $member->bookings()
            ->with('unit.facility')
            ->whereNull('purpose')
            ->whereNotIn('status', ['cancelled', 'no_show', 'rejected'])
            ->where('ends_at', '>', now())
            ->orderBy('starts_at')
            ->limit(3)
            ->get();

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

        $facilities = Facility::active()->with('units')->orderBy('id')->limit(4)->get();

        return view('shared.home', [
            'bookings' => $bookings,
            'shares' => $shares,
            'notifications' => $notifications,
            'ban' => PenaltyService::activeBan($member),
            'facilities' => $facilities,
        ]);
    }
}
