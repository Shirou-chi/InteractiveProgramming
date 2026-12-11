<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

namespace App\Observers;

use App\Models\Notification;

class InAppNotificationObserver implements Observer
{
    public function update(Subject $subject)
    {
        Notification::create([
            'user_id' => $subject->getUser()->id,
            'type' => $subject->getType(),
            'message' => $subject->getMessage(),
            'action_url' => $subject->getLink(),
        ]);
    }
}
