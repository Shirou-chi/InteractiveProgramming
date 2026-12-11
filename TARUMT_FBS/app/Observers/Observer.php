<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

namespace App\Observers;

interface Observer
{
    public function update(Subject $subject);
}
