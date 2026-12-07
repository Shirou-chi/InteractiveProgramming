<?php

namespace App\Patterns\Facility;

class UnitFacilityCreator extends FacilityCreator
{
    public function createFacility(): FacilityType
    {
        return new UnitFacility();
    }
}
