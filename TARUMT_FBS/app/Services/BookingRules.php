<?php

/** Author: Low Jwen Siong (M3 Booking & Queue) */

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

    const MAX_PER_DAY = 3;

    const RELEASE_TIME = '21:30';

    const HALL_FACILITY = 'Sports Complex (Whole Hall)';

    const HALL_COVERS = 'Badminton';

    public static function opensAt(Carbon $date)
    {
        return Carbon::parse($date->copy()->subDays(2)->toDateString() . ' ' . self::RELEASE_TIME);
    }

    public static function isOpen(Carbon $date)
    {
        return self::opensAt($date)->lte(now());
    }

    public static function opensLabel(Carbon $date)
    {
        return 'Opens ' . self::opensAt($date)->format('D H:i');
    }

    public static function lockedState(Carbon $startsAt)
    {
        if (self::isOpen($startsAt)) {
            return null;
        }

        return ['state' => 'unreleased', 'label' => self::opensLabel($startsAt), 'left' => 0];
    }

    public static function nextRelease()
    {
        $release = Carbon::parse(today()->toDateString() . ' ' . self::RELEASE_TIME);

        return $release->isFuture() ? $release : $release->addDay();
    }

    public static function linkedFacilityIds(Facility $facility)
    {
        if ($facility->name === self::HALL_FACILITY) {
            return Facility::where('name', self::HALL_COVERS)->pluck('id')->push($facility->id)->all();
        }

        if ($facility->name === self::HALL_COVERS) {
            return Facility::where('name', self::HALL_FACILITY)->pluck('id')->push($facility->id)->all();
        }

        return [$facility->id];
    }

    public static function hallFacilities()
    {
        return once(fn () => Facility::whereIn('name', [self::HALL_COVERS, self::HALL_FACILITY])->get(['id', 'name']));
    }

    public static function lockUnits(Unit $unit)
    {
        $name = $unit->facility->name;

        if (! in_array($name, [self::HALL_FACILITY, self::HALL_COVERS])) {
            return Unit::whereKey($unit->id)->lockForUpdate()->get();
        }

        $facilities = self::hallFacilities();
        $lockUnitsOf = fn ($facility) => Unit::whereIn('facility_id', $facilities->where('name', $facility)->pluck('id'))->orderBy('id')->lockForUpdate()->get();
        $courts = $name === self::HALL_FACILITY ? $lockUnitsOf(self::HALL_COVERS) : Unit::whereKey($unit->id)->lockForUpdate()->get();

        return $courts->merge($lockUnitsOf(self::HALL_FACILITY))->sortBy('id')->values();
    }

    public static function hasRoom(Unit $unit, Carbon $startsAt, Carbon $endsAt, $ignoreId = null)
    {
        self::lockUnits($unit);

        foreach (self::dailyWindows($startsAt, $endsAt) as [$from, $to]) {
            $bookings = self::bookingsBetween($unit->facility, $from, $to)->where('id', '!=', $ignoreId);
            $closures = self::closuresBetween($unit->facility, $from, $to);

            if (self::slotState($unit, $from, $to, $bookings, $closures)['state'] !== 'free') {
                return false;
            }
        }

        return true;
    }

    public static function dailyWindows(Carbon $startsAt, Carbon $endsAt)
    {
        $windows = [];
        $days = (int) $startsAt->copy()->startOfDay()->diffInDays($endsAt->copy()->startOfDay());

        for ($i = 0; $i <= $days; $i++) {
            $day = $startsAt->copy()->startOfDay()->addDays($i)->toDateString();
            $windows[] = [Carbon::parse($day . ' ' . $startsAt->format('H:i:s')), Carbon::parse($day . ' ' . $endsAt->format('H:i:s'))];
        }

        return $windows;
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

        $hallClash = $bookings->contains(function ($booking) use ($unit, $startsAt, $endsAt) {
            return $booking->unit->facility_id != $unit->facility_id && $booking->overlaps($startsAt, $endsAt);
        });

        if ($hallClash) {
            return ['state' => 'booked', 'label' => 'Booked', 'left' => 0];
        }

        $taken = $bookings->filter(function ($booking) use ($unit, $startsAt, $endsAt) {
            return $booking->unit_id == $unit->id && $booking->overlaps($startsAt, $endsAt);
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
            ->with('unit')
            ->whereIn('unit_id', Unit::whereIn('facility_id', self::linkedFacilityIds($facility))->pluck('id'))
            ->where('starts_at', '<', $to)
            ->where('ends_at', '>', $from)
            ->get()
            ->filter(fn ($booking) => $booking->overlaps($from, $to));
    }

    public static function activeBookings()
    {
        return Booking::whereNotIn('status', ['cancelled', 'no_show'])
            ->where(function ($query) {
                $query->where('status', '!=', 'pending')
                    ->orWhereNotNull('approved_by')
                    ->orWhereNotNull('purpose')
                    ->orWhere('created_at', '>', now()->subMinutes(self::PENDING_HOLD_MINUTES))
                    ->orWhere(fn ($query) => $query->heldOpenMatch())
                    ->orWhere(fn ($query) => $query->heldSplit());
            });
    }

    public static function dayBookings(Member $member, $ignoreId = null)
    {
        return self::activeBookings()
            ->with('unit.facility')
            ->where(function ($query) use ($member) {
                $query->where('member_id', $member->user_id)
                    ->orWhereHas('bookingParticipants', fn ($query) => $query->where('member_id', $member->user_id));
            })
            ->whereNull('purpose')
            ->where('starts_at', '>=', today())
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->get();
    }

    public static function clashFor(Member $member, Carbon $startsAt, Carbon $endsAt, $ignoreId = null)
    {
        return self::dayBookings($member, $ignoreId)->first(fn ($booking) => $booking->starts_at < $endsAt && $booking->ends_at > $startsAt);
    }

    public static function dayLimitReached(Member $member, Carbon $day, $ignoreId = null)
    {
        return self::dayBookings($member, $ignoreId)->filter(fn ($booking) => $booking->starts_at->isSameDay($day))->count() >= self::MAX_PER_DAY;
    }

    public static function clashMessage(Booking $booking)
    {
        return 'You already have a booking at ' . $booking->starts_at->format('H:i') . '-' . $booking->ends_at->format('H:i') . ' (' . $booking->unit->facility->name . ' ' . $booking->unit->name . ').';
    }

    public static function dayLimitMessage(Carbon $day)
    {
        return "You've reached " . self::MAX_PER_DAY . ' bookings on ' . $day->format('D j M') . '.';
    }

    public static function unpaidHolds(Member $member)
    {
        return Booking::with('unit.facility')
            ->where('member_id', $member->user_id)
            ->where('status', 'pending')
            ->whereNull('purpose')
            ->where(function ($query) {
                $query->where(function ($query) {
                    $query->where('created_at', '>', now()->subMinutes(self::PENDING_HOLD_MINUTES))
                        ->whereDoesntHave('payments', function ($query) {
                            $query->where('status', 'paid');
                        });
                })->orWhere(fn ($query) => $query->heldOpenMatch());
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

    // Asks M1's eligibility API whether the member is banned. Falls back to
    // reading M1's penalties directly only when the API cannot be reached.
    public static function isBanned(Member $member)
    {
        $eligibility = EligibilityClient::check($member->user_id, 'M3');

        if (is_array($eligibility) && array_key_exists('banned', $eligibility)) {
            return (bool) $eligibility['banned'];
        }

        return self::activeBan($member) !== null;
    }

    public static function eventRate(Facility $facility, $dayType, $role = null)
    {
        $prices = Price::where('facility_id', $facility->id)->where('day_type', $dayType)->get();

        if ($prices->isEmpty()) {
            $prices = Price::whereIn('facility_id', self::linkedFacilityIds($facility))->where('day_type', $dayType)->get();
        }

        if ($role === 'alumni') {
            foreach (['alumni', 'staff', 'public'] as $name) {
                $row = $prices->firstWhere('role', $name);

                if ($row && (float) $row->amount > 0) {
                    return (float) $row->amount;
                }
            }
        }

        return (float) $prices->max('amount');
    }

    public static function priceFor(Facility $facility, $role, Carbon $date)
    {
        return Price::where('facility_id', $facility->id)
            ->where('role', $role)
            ->where('day_type', $date->isWeekend() ? 'weekend' : 'weekday')
            ->value('amount');
    }
}
