<?php

namespace App\Patterns\Facility;

use App\Models\Facility;

interface FacilityType
{
    public function slotsFor(Facility $facility, string $date): array;

    public function bookingLabel(): string;

    public function slotMinutes(): int;
}
