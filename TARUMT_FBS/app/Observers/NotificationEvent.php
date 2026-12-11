<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

namespace App\Observers;

use App\Models\User;

class NotificationEvent implements Subject
{
    private $observers = [];
    private $user;
    private $type;
    private $message;
    private $link;
    private $emailOptions;

    public function __construct(User $user, string $type, string $message, ?string $link = null, array $emailOptions = [])
    {
        $this->user = $user;
        $this->type = $type;
        $this->message = $message;
        $this->link = $link;
        $this->emailOptions = $emailOptions;
    }

    public function attach(Observer $observer)
    {
        $this->observers[] = $observer;
    }

    public function detach(Observer $observer)
    {
        $index = array_search($observer, $this->observers, true);

        if ($index !== false) {
            unset($this->observers[$index]);
        }
    }

    public function notifyObservers()
    {
        foreach ($this->observers as $observer) {
            $observer->update($this);
        }
    }

    public function getUser()
    {
        return $this->user;
    }

    public function getType()
    {
        return $this->type;
    }

    public function getMessage()
    {
        return $this->message;
    }

    public function getLink()
    {
        return $this->link;
    }

    public function getEmailOptions()
    {
        return $this->emailOptions;
    }
}
