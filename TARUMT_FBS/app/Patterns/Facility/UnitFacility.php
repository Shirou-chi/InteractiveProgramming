<?php

/** Author: Ching Yong Le (M2 Facility & Schedule) */

namespace App\Patterns\Facility;

use App\Models\Facility;
use Illuminate\Support\Carbon;

class UnitFacility implements FacilityType
{
    public function slotsFor(Facility $facility, string $date): array
    {
        $slots = [];
        $closesAt = Carbon::parse($date . ' ' . $facility->closes_at);

        foreach ($facility->units->where('is_active', true) as $unit) {
            $startsAt = Carbon::parse($date . ' ' . $facility->opens_at);

            while ($startsAt->copy()->addHour()->lte($closesAt)) {
                $slots[] = [
                    'unit' => $unit->name,
                    'unit_id' => $unit->id,
                    'starts_at' => $startsAt->copy(),
                    'ends_at' => $startsAt->copy()->addHour(),
                ];
                $startsAt->addHour();
            }
        }

        return $slots;
    }

    public function bookingLabel(): string
    {
        return '1-hour slots';
    }

    public function slotMinutes(): int
    {
        return 60;
    }
}
