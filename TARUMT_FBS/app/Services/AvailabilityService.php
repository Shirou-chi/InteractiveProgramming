<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Closure;
use App\Models\DamageReport;
use App\Models\Facility;
use App\Patterns\Facility\FacilityTypeService;
use Illuminate\Support\Carbon;

class AvailabilityService
{
    const PENDING_HOLD_MINUTES = 15;

    const NOT_TAKEN_STATUSES = ['cancelled', 'no_show', 'rejected'];

    public static function dayType(string $date): string
    {
        return Carbon::parse($date)->isWeekend() ? 'weekend' : 'weekday';
    }

    public static function priceFor(Facility $facility, string $role, string $dayType): ?string
    {
        if (in_array($role, ['student', 'staff'])) {
            return $facility->prices->whereIn('role', ['student', 'staff'])->isNotEmpty() ? '0.00' : null;
        }

        if (! in_array($role, $facility->outsiderRoles())) {
            return null;
        }

        $price = $facility->prices->where('role', $role)->where('day_type', $dayType)->first();

        return $price?->amount;
    }

    public static function closuresFor(Facility $facility, string $date)
    {
        $from = Carbon::parse($date)->startOfDay();

        return Closure::with('unit')
            ->where('facility_id', $facility->id)
            ->where('starts_at', '<', $from->copy()->addDay())
            ->where('ends_at', '>', $from)
            ->orderBy('starts_at')
            ->get();
    }

    public static function slotsFor(Facility $facility, string $date): array
    {
        $from = Carbon::parse($date)->startOfDay();
        $unitIds = $facility->units->pluck('id');

        $closures = self::closuresFor($facility, $date);
        $bookings = self::takenBookings($unitIds, $from, $from->copy()->addDay());
        $brokenUnitIds = DamageReport::whereIn('unit_id', $unitIds)->where('status', '!=', 'resolved')->pluck('unit_id')->all();
        $shared = $facility->booking_mode === 'shared';

        $slots = [];

        foreach (FacilityTypeService::creatorFor($facility)->slotsFor($facility, $date) as $slot) {
            $slots[] = self::checkSlot($slot, $closures, $bookings, $brokenUnitIds, $shared);
        }

        return $slots;
    }

    public static function onlyTaken($query)
    {
        return $query->whereNotIn('status', self::NOT_TAKEN_STATUSES)
            ->where(function ($query) {
                $query->where('status', '!=', 'pending')
                    ->orWhere('created_at', '>', now()->subMinutes(self::PENDING_HOLD_MINUTES));
            });
    }

    private static function takenBookings($unitIds, Carbon $from, Carbon $to)
    {
        return self::onlyTaken(Booking::whereIn('unit_id', $unitIds))
            ->where('starts_at', '<', $to)
            ->where('ends_at', '>', $from)
            ->get();
    }

    private static function checkSlot(array $slot, $closures, $bookings, array $brokenUnitIds, bool $shared): array
    {
        $unitId = $slot['unit_id'];
        $startsAt = $slot['starts_at'];
        $endsAt = $slot['ends_at'];

        $closure = $closures->first(function ($closure) use ($unitId, $startsAt, $endsAt) {
            $coversUnit = $closure->unit_id === null || $closure->unit_id == $unitId;

            return $coversUnit && $closure->starts_at < $endsAt && $closure->ends_at > $startsAt;
        });

        $taken = $bookings->filter(function ($booking) use ($unitId, $startsAt, $endsAt) {
            return $booking->unit_id == $unitId && $booking->starts_at < $endsAt && $booking->ends_at > $startsAt;
        })->count();

        $room = $shared ? $slot['spots'] : 1;
        $reason = null;

        if ($startsAt->lte(now())) {
            $reason = 'Past';
        } elseif ($closure) {
            $reason = $closure->reason;
        } elseif (in_array($unitId, $brokenUnitIds)) {
            $reason = 'Under repair';
        } elseif ($taken >= $room) {
            $reason = 'Booked';
        }

        $spotsLeft = null;

        if ($shared) {
            $spotsLeft = $reason === null ? $room - $taken : 0;
        }

        return [
            'unitID' => $unitId,
            'unit' => $slot['unit'],
            'startsAt' => $startsAt->format('Y-m-d H:i:s'),
            'endsAt' => $endsAt->format('Y-m-d H:i:s'),
            'available' => $reason === null,
            'spotsLeft' => $spotsLeft,
            'reason' => $reason,
        ];
    }
}
