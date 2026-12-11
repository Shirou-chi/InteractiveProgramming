<?php

/** Author: Low Jwen Siong (M3 Booking & Queue) */

namespace App\States;

class PendingState implements BookingState
{
    public function status(): string
    {
        return 'pending';
    }

    public function confirm(BookingContext $context)
    {
        $context->setState(new ConfirmedState());
    }

    public function checkIn(BookingContext $context)
    {
        throw new BookingStateException('This booking is not paid yet, so it cannot be checked in.');
    }

    public function markNoShow(BookingContext $context)
    {
        throw new BookingStateException('This booking is not paid yet, so it cannot be marked as a no-show.');
    }

    public function cancel(BookingContext $context)
    {
        $context->setState(new CancelledState());
    }

    public function reschedule(BookingContext $context, $startsAt, $endsAt)
    {
        throw new BookingStateException('Please pay for this booking before you reschedule it.');
    }
}
