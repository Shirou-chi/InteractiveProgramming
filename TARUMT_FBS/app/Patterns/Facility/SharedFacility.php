<?php

namespace App\Patterns\Facility;

use App\Models\Facility;
use Illuminate\Support\Carbon;

class SharedFacility implements FacilityType
{
    public function slotsFor(Facility $facility, string $date): array
    {
        $unit = $facility->units->where('is_active', true)->first();

        if ($unit === null) {
            return [];
        }

        $slots = [];
        $startsAt = Carbon::parse($date . ' ' . $facility->opens_at);
        $closesAt = Carbon::parse($date . ' ' . $facility->closes_at);

        while ($startsAt->copy()->addHours(2)->lte($closesAt)) {
            $slots[] = [
                'unit' => $unit->name,
                'unit_id' => $unit->id,
                'starts_at' => $startsAt->copy(),
                'ends_at' => $startsAt->copy()->addHours(2),
                'spots' => $unit->max_pax,
            ];
            $startsAt->addHours(2);
        }

        return $slots;
    }

    public function bookingLabel(): string
    {
        return '2-hour shared sessions';
    }

    public function slotMinutes(): int
    {
        return 120;
    }
}
