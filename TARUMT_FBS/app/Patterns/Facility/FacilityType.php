<?php

/** Author: Ching Yong Le (M2 Facility & Schedule) */

namespace App\Patterns\Facility;

use App\Models\Facility;

interface FacilityType
{
    public function slotsFor(Facility $facility, string $date): array;

    public function bookingLabel(): string;

    public function slotMinutes(): int;
}
