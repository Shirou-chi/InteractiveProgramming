<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Closure;
use App\Models\Facility;
use App\Models\Unit;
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
            return $facility->hasPriceFor($role) ? '0.00' : null;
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

        $linkedUnitIds = Unit::whereIn('facility_id', BookingRules::linkedFacilityIds($facility))->pluck('id');

        $closures = self::closuresFor($facility, $date);
        $bookings = self::takenBookings($linkedUnitIds, $from, $from->copy()->addDay());
        $shared = $facility->booking_mode === 'shared';

        $slots = [];

        foreach (FacilityTypeService::creatorFor($facility)->slotsFor($facility, $date) as $slot) {
            $slots[] = self::checkSlot($slot, $closures, $bookings, $shared, $unitIds->all());
        }

        return $slots;
    }

    public static function scheduleGrid(Facility $facility, string $date): array
    {
        $shared = $facility->booking_mode === 'shared';
        $hours = [];
        $rows = [];

        foreach (self::slotsFor($facility, $date) as $slot) {
            if (Carbon::parse($slot['endsAt'])->lte(now())) {
                continue;
            }

            $hour = substr($slot['startsAt'], 11, 5);
            $hours[$hour] = $hour;
            $reason = $slot['reason'];

            if ($reason === 'Past') {
                $reason = 'Already started';
            } elseif ($shared && $reason === 'Booked') {
                $reason = 'Full';
            }

            $rows[$slot['unitID']]['unitID'] = $slot['unitID'];
            $rows[$slot['unitID']]['unit'] = $slot['unit'];
            $rows[$slot['unitID']]['cells'][] = [
                'hour' => $hour,
                'free' => $slot['available'],
                'spotsLeft' => $slot['spotsLeft'],
                'reason' => $reason,
            ];
        }

        return [
            'date' => $date,
            'shared' => $shared,
            'hours' => array_values($hours),
            'rows' => array_values($rows),
        ];
    }

    public static function onlyTaken($query)
    {
        return $query->whereNotIn('status', self::NOT_TAKEN_STATUSES)
            ->where(function ($query) {
                $query->where('status', '!=', 'pending')
                    ->orWhereNotNull('approved_by')
                    ->orWhereNotNull('purpose')
                    ->orWhere('created_at', '>', now()->subMinutes(self::PENDING_HOLD_MINUTES))
                    ->orWhere(fn ($query) => $query->heldOpenMatch());
            });
    }

    public static function closureConflictBookings($query)
    {
        return $query->where(function ($query) {
            self::onlyTaken($query)->orWhere(function ($query) {
                $query->where('status', 'pending')
                    ->whereHas('payments.shares', fn ($query) => $query->where('status', 'paid'));
            });
        })->whereIn('status', ['pending', 'confirmed']);
    }

    private static function takenBookings($unitIds, Carbon $from, Carbon $to)
    {
        return self::onlyTaken(Booking::whereIn('unit_id', $unitIds))
            ->where('starts_at', '<', $to)
            ->where('ends_at', '>', $from)
            ->get();
    }

    private static function checkSlot(array $slot, $closures, $bookings, bool $shared, array $ownUnitIds): array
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

        $linkedTaken = $bookings->contains(function ($booking) use ($ownUnitIds, $startsAt, $endsAt) {
            return ! in_array($booking->unit_id, $ownUnitIds) && $booking->starts_at < $endsAt && $booking->ends_at > $startsAt;
        });

        $room = $shared ? $slot['spots'] : 1;
        $reason = null;

        if ($startsAt->lte(now())) {
            $reason = 'Past';
        } elseif ($closure) {
            $reason = $closure->reason;
        } elseif ($linkedTaken || $taken >= $room) {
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
