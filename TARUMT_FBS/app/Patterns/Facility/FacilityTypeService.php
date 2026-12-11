<?php

/** Author: Ching Yong Le (M2 Facility & Schedule) */

namespace App\Patterns\Facility;

use App\Models\Facility;

class FacilityTypeService
{
    public static function creatorFor(Facility $facility): FacilityCreator
    {
        if ($facility->booking_mode === 'shared') {
            return new SharedFacilityCreator();
        }

        return new UnitFacilityCreator();
    }
}
