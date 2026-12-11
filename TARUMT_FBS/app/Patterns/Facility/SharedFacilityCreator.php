<?php

/** Author: Ching Yong Le (M2 Facility & Schedule) */

namespace App\Patterns\Facility;

class SharedFacilityCreator extends FacilityCreator
{
    public function createFacility(): FacilityType
    {
        return new SharedFacility();
    }
}
