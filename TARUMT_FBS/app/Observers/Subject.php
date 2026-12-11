<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

namespace App\Observers;

interface Subject
{
    public function attach(Observer $observer);

    public function detach(Observer $observer);

    public function notifyObservers();
}
