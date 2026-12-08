<?php

namespace App\Observers;

use App\Models\NotificationPreference;
use App\Services\EmailService;

class EmailNotificationObserver implements Observer
{
    public function update(Subject $subject)
    {
        $user = $subject->getUser();

        $preference = NotificationPreference::where('user_id', $user->id)
            ->where('type', $subject->getType())
            ->orderBy('id')
            ->value('send_email');
        $wantsEmail = $subject->getType() === 'ban'
            || ($preference ?? ($subject->getType() === 'split_request'));

        if (! $wantsEmail) {
            return;
        }

        $options = $subject->getEmailOptions();
        $buttonText = $subject->getLink() ? ($options['buttonText'] ?? 'View details') : null;

        EmailService::send($user->email, 'TAR UMT FBS: ' . NotificationCenter::TYPES[$subject->getType()], $subject->getMessage(), $buttonText, $subject->getLink(), $options);
    }
}
