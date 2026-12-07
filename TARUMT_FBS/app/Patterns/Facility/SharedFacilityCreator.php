<?php

namespace App\Patterns\Facility;

class SharedFacilityCreator extends FacilityCreator
{
    public function createFacility(): FacilityType
    {
        return new SharedFacility();
    }
}
