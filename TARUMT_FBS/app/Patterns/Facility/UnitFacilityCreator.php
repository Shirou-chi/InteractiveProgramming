<?php

/** Author: Ching Yong Le (M2 Facility & Schedule) */

namespace App\Patterns\Facility;

class UnitFacilityCreator extends FacilityCreator
{
    public function createFacility(): FacilityType
    {
        return new UnitFacility();
    }
}
