<?php

namespace App\Http\Controllers;

use App\Models\AlumniProfile;
use App\Models\Booking;
use App\Models\DamageReport;
use App\Models\PenaltyAppeal;
use App\Models\Refund;
use App\Support\AdminFacilityAccess;

class AdminHomeController extends Controller
{
    public function index()
    {
        $todayBookings = AdminFacilityAccess::scopeThroughUnit(Booking::whereDate('starts_at', today())->where('status', '!=', 'cancelled'));

        $items = collect(self::openItems())->where('count', '>', 0);

        return view('shared.admin-home', [
            'bookingsToday' => (clone $todayBookings)->count(),
            'checkedInToday' => (clone $todayBookings)->whereNotNull('checked_in_at')->count(),
            'items' => $items,
            'total' => $items->sum('count'),
            'toReview' => $items->sum('count'),
        ]);
    }

    public static function openItems()
    {
        $items = [
            [
                'what' => 'Event requests waiting for approval',
                'module' => 'Event requests',
                'count' => AdminFacilityAccess::scopeThroughUnit(Booking::whereNotNull('purpose')->where('status', 'pending')->whereNull('approved_by'))->count(),
                'url' => route('booking.admin.event-approval'),
            ],
            [
                'what' => 'Damage reports not assigned yet',
                'module' => 'Damage reports',
                'count' => AdminFacilityAccess::scopeThroughUnit(DamageReport::where('status', DamageReport::OPEN))->count(),
                'url' => route('facility.admin.damage-reports', ['status' => DamageReport::OPEN]),
            ],
        ];

        if (auth()->user()?->admin?->isSuperAdmin()) {
            array_push($items,
            [
                'what' => 'Penalty appeals to review',
                'module' => 'Appeals',
                'count' => PenaltyAppeal::where('status', 'pending')->count(),
                'url' => route('member.admin.appeals'),
            ],
            [
                'what' => 'Refund requests to review',
                'module' => 'Refunds',
                'count' => Refund::where('status', 'pending')->count(),
                'url' => route('payment.admin.refunds'),
            ],
            [
                'what' => 'Alumni accounts to verify',
                'module' => 'Users',
                'count' => AlumniProfile::whereNull('verified_at')->whereNull('rejected_at')->count(),
                'url' => route('member.admin.users', ['status' => 'pending-alumni']),
            ]);
        }

        return $items;
    }
}
