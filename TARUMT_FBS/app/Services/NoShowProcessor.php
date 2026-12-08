<?php

namespace App\Services;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;

class NoShowProcessor
{
    public const CHECK_IN_GRACE_MINUTES = NoShowMarker::LATE_MINUTES;

    public static function run(bool $includePast = false): array
    {
        $marked = NoShowMarker::markAll($includePast);
        $banned = 0;

        foreach ($marked as $booking) {
            $reason = 'No-show: '.$booking->unit->facility->name.' '.$booking->unit->name
                .' on '.$booking->starts_at->format('d M Y');

            try {
                PenaltyService::create($booking->member, 'ban', Str::limit($reason, 250), 0, 3, $booking->id);
                $banned++;
            } catch (UniqueConstraintViolationException) {
                // Another scheduler or admin request created this booking's penalty.
            }
        }

        return ['marked' => count($marked), 'banned' => $banned];
    }
}
