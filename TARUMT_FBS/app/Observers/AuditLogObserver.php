<?php

namespace App\Observers;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

class AuditLogObserver implements Observer
{
    public function update(Subject $subject)
    {
        AuditLog::create([
            'user_id' => Auth::id() ?? $subject->getUser()->id,
            'action' => 'Sent notification',
            'target' => 'Member #' . $subject->getUser()->id,
            'reason' => NotificationCenter::TYPES[$subject->getType()],
        ]);
    }
}
