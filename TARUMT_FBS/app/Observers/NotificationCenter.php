<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

namespace App\Observers;

use App\Models\User;
use InvalidArgumentException;

class NotificationCenter
{
    public const TYPES = [
        'booking_reminder' => 'Booking reminders',
        'event_decision' => 'Event decisions',
        'open_match' => 'Open-match joins',
        'split_request' => 'Split-payment requests',
        'ban' => 'Ban and appeal notices',
        'account' => 'Account updates',
    ];

    public static function send(User $user, string $type, string $message, ?string $link = null, array $emailOptions = [], bool $recordNotificationAudit = true)
    {
        if (! array_key_exists($type, self::TYPES)) {
            throw new InvalidArgumentException('Unknown notification type: ' . $type);
        }

        $event = new NotificationEvent($user, $type, $message, $link, $emailOptions);
        $event->attach(new InAppNotificationObserver());
        $event->attach(new EmailNotificationObserver());
        if ($recordNotificationAudit) {
            $event->attach(new AuditLogObserver());
        }
        $event->notifyObservers();
    }
}
