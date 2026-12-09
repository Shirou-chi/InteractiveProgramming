<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Closure;
use App\Models\Facility;
use App\Models\Member;
use App\Models\Price;
use App\Models\Unit;
use App\Observers\NotificationCenter;
use App\States\BookingContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class BookingRules
{
    const PENDING_HOLD_MINUTES = 15;

    const MAX_UNPAID_HOLDS = 2;

    public static function hasRoom(Unit $unit, Carbon $startsAt, Carbon $endsAt, $ignoreId = null)
    {
        $facility = Facility::sharedLock()->find($unit->facility_id);
        if (! $facility?->is_active) {
            return false;
        }

        $unit = Unit::lockForUpdate()->find($unit->id);
        if (! $unit?->is_active) {
            return false;
        }

        $unit->setRelation('facility', $facility);
        $bookings = self::bookingsBetween($facility, $startsAt, $endsAt)->where('id', '!=', $ignoreId);
        $closures = self::closuresBetween($facility, $startsAt, $endsAt);

        return self::slotState($unit, $startsAt, $endsAt, $bookings, $closures)['state'] === 'free';
    }

    public static function slotState(Unit $unit, Carbon $startsAt, Carbon $endsAt, $bookings, $closures)
    {
        if ($startsAt->isPast()) {
            return ['state' => 'booked', 'label' => 'Past', 'left' => 0];
        }

        foreach ($closures as $closure) {
            $coversUnit = $closure->unit_id === null || $closure->unit_id == $unit->id;

            if ($coversUnit && $closure->starts_at < $endsAt && $closure->ends_at > $startsAt) {
                return ['state' => 'closed', 'label' => $closure->reason, 'left' => 0];
            }
        }

        $taken = $bookings->filter(function ($booking) use ($unit, $startsAt, $endsAt) {
            return $booking->unit_id == $unit->id && $booking->starts_at < $endsAt && $booking->ends_at > $startsAt;
        })->count();

        $room = $unit->facility->booking_mode === 'shared' ? $unit->max_pax : 1;

        if ($taken >= $room) {
            return ['state' => 'booked', 'label' => $room === 1 ? 'Booked' : 'Full', 'left' => 0];
        }

        return ['state' => 'free', 'label' => 'Open', 'left' => $room - $taken];
    }

    public static function bookingsBetween(Facility $facility, Carbon $from, Carbon $to)
    {
        return self::activeBookings()
            ->whereIn('unit_id', $facility->units()->pluck('id'))
            ->where('starts_at', '<', $to)
            ->where('ends_at', '>', $from)
            ->get();
    }

    public static function activeBookings()
    {
        return Booking::whereNotIn('status', ['cancelled', 'no_show'])
            ->where(function ($query) {
                $query->where('status', '!=', 'pending')
                    ->orWhereNotNull('approved_by')
                    ->orWhereNotNull('purpose')
                    ->orWhere('created_at', '>', now()->subMinutes(self::PENDING_HOLD_MINUTES));
            });
    }

    public static function bookingsBlockingDeactivation()
    {
        return self::activeBookings()
            ->where('status', '!=', 'rejected')
            ->where('ends_at', '>', now());
    }

    public static function unpaidHolds(Member $member)
    {
        return Booking::with('unit.facility')
            ->where('member_id', $member->user_id)
            ->where('status', 'pending')
            ->whereNull('purpose')
            ->where('created_at', '>', now()->subMinutes(self::PENDING_HOLD_MINUTES))
            ->whereDoesntHave('payments', function ($query) {
                $query->where('status', 'paid');
            })
            ->orderBy('starts_at')
            ->get();
    }

    public static function expireOverdueEvents()
    {
        $events = Booking::whereNotNull('purpose')
            ->whereNotNull('approved_by')
            ->where('status', 'pending')
            ->get();

        foreach ($events as $event) {
            $cancelled = DB::transaction(function () use ($event) {
                $fresh = Booking::lockForUpdate()->find($event->id);

                if (! $fresh || $fresh->status !== 'pending' || ! $fresh->approved_by) {
                    return false;
                }

                $deposit = $fresh->payments()->where('type', 'deposit')->first();

                if ($deposit) {
                    $overdue = $deposit->status === 'pending' && $deposit->due_at->isPast();
                } else {
                    $overdue = $fresh->starts_at->lte(now()->addDay());
                }

                if (! $overdue) {
                    return false;
                }

                $fresh->reject_reason = 'Deposit not paid in time';
                (new BookingContext($fresh))->cancel();

                return true;
            });

            if ($cancelled) {
                NotificationCenter::send(
                    $event->member->user,
                    'event_decision',
                    $event->purpose . ' on ' . $event->starts_at->format('D j M Y, H:i') . '-' . $event->ends_at->format('H:i') . ' was cancelled because the deposit was not paid in time.',
                    route('booking.event-status')
                );
            }
        }
    }

    public static function closuresBetween(Facility $facility, Carbon $from, Carbon $to)
    {
        return Closure::where('facility_id', $facility->id)
            ->where('starts_at', '<', $to)
            ->where('ends_at', '>', $from)
            ->get();
    }

    public static function roleOf(Member $member)
    {
        if ($member->studentProfile) {
            return 'student';
        } elseif ($member->staffProfile) {
            return 'staff';
        } elseif ($member->alumniProfile?->verified_at && ! $member->alumniProfile->rejected_at) {
            return 'alumni';
        }

        return 'public';
    }

    public static function canBook(Facility $facility, $role)
    {
        if (! $facility->is_active) {
            return false;
        }

        if ($role === 'alumni') {
            return $facility->allow_alumni;
        } elseif ($role === 'public') {
            return $facility->allow_public;
        }

        return true;
    }

    public static function activeBan(Member $member)
    {
        return PenaltyService::activeBan($member);
    }

    public static function priceFor(Facility $facility, $role, Carbon $date)
    {
        if (in_array($role, ['student', 'staff'], true)) {
            return '0.00';
        }

        return Price::where('facility_id', $facility->id)
            ->where('role', $role)
            ->where('day_type', $date->isWeekend() ? 'weekend' : 'weekday')
            ->value('amount');
    }
}
