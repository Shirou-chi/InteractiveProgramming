<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

namespace App\Observers;

use App\Models\NotificationPreference;
use App\Services\EmailService;

class EmailNotificationObserver implements Observer
{
    public function update(Subject $subject)
    {
        $user = $subject->getUser();
        $options = $subject->getEmailOptions();
        $forceEmail = (bool) ($options['forceEmail'] ?? false);
        $emailSubject = $options['emailSubject'] ?? 'TAR UMT FBS: ' . NotificationCenter::TYPES[$subject->getType()];
        unset($options['forceEmail'], $options['emailSubject']);

        $preference = NotificationPreference::where('user_id', $user->id)
            ->where('type', $subject->getType())
            ->orderBy('id')
            ->value('send_email');
        $wantsEmail = $forceEmail || $subject->getType() === 'ban'
            || ($preference ?? ($subject->getType() === 'split_request'));

        if (! $wantsEmail) {
            return;
        }

        $buttonText = $subject->getLink() ? ($options['buttonText'] ?? 'View details') : null;

        EmailService::send($user->email, $emailSubject, $subject->getMessage(), $buttonText, $subject->getLink(), $options);
    }
}
