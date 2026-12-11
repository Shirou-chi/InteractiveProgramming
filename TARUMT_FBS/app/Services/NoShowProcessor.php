<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

namespace App\Services;

use App\Models\Booking;
use App\States\BookingContext;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class NoShowProcessor
{
    public const CHECK_IN_GRACE_MINUTES = NoShowMarker::LATE_MINUTES;

    public static function run(bool $includePast = false): array
    {
        $marked = [];
        $banned = 0;

        Booking::query()
            ->where('status', 'confirmed')
            ->whereNull('checked_in_at')
            ->where('starts_at', '<', now()->subMinutes(self::CHECK_IN_GRACE_MINUTES))
            ->when(! $includePast, fn ($query) => $query->whereNull('purpose')->where('ends_at', '>', now()))
            ->with('member.user', 'unit.facility')
            ->chunkById(100, function ($bookings) use (&$marked, $includePast): void {
                foreach ($bookings as $candidate) {
                    $changed = DB::transaction(function () use ($candidate, $includePast): bool {
                        $booking = Booking::query()->lockForUpdate()->find($candidate->id);

                        if (! $booking || $booking->status !== 'confirmed' || $booking->checked_in_at !== null
                            || $booking->starts_at->gte(now()->subMinutes(self::CHECK_IN_GRACE_MINUTES))
                            || (! $includePast && ($booking->purpose !== null || $booking->ends_at->lte(now())))) {
                            return false;
                        }

                        (new BookingContext($booking))->markNoShow();

                        return true;
                    });

                    if ($changed) {
                        $marked[] = $candidate;
                    }
                }
            });

        foreach ($marked as $booking) {
            NoShowMarker::tell($booking);
        }

        Booking::query()
            ->with('member.user', 'unit.facility')
            ->where('status', 'no_show')
            ->whereDoesntHave('penalty')
            ->when(! $includePast, fn ($query) => $query->whereNull('purpose')->where('ends_at', '>', now()))
            ->chunkById(100, function ($bookings) use (&$banned): void {
                foreach ($bookings as $booking) {
                    $reason = 'No-show: '.$booking->unit->facility->name.' '.$booking->unit->name
                        .' on '.$booking->starts_at->format('d M Y');

                    try {
                        PenaltyService::create($booking->member, 'ban', Str::limit($reason, 250), 0, null, $booking->id);
                        $banned++;
                    } catch (UniqueConstraintViolationException) {
                        // Another scheduler or admin request created this booking's penalty.
                    }
                }
            });

        return ['marked' => count($marked), 'banned' => $banned];
    }
}
