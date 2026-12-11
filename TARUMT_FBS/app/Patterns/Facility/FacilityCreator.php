<?php

/** Author: Ching Yong Le (M2 Facility & Schedule) */

namespace App\Patterns\Facility;

use App\Models\Facility;

abstract class FacilityCreator
{
    abstract public function createFacility(): FacilityType;

    public function slotsFor(Facility $facility, string $date): array
    {
        $type = $this->createFacility();

        return $type->slotsFor($facility, $date);
    }

    public function bookingLabel(): string
    {
        $type = $this->createFacility();

        return $type->bookingLabel();
    }

    public function slotMinutes(): int
    {
        $type = $this->createFacility();

        return $type->slotMinutes();
    }
}
