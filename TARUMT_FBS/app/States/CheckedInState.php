<?php

/** Author: Low Jwen Siong (M3 Booking & Queue) */

namespace App\States;

class CheckedInState implements BookingState
{
    public function status(): string
    {
        return 'checked_in';
    }

    public function confirm(BookingContext $context)
    {
        throw new BookingStateException('This booking is already checked in, so it cannot be changed.');
    }

    public function checkIn(BookingContext $context)
    {
        throw new BookingStateException('This booking is already checked in, so it cannot be changed.');
    }

    public function markNoShow(BookingContext $context)
    {
        throw new BookingStateException('This booking is already checked in, so it cannot be changed.');
    }

    public function cancel(BookingContext $context)
    {
        throw new BookingStateException('This booking is already checked in, so it cannot be changed.');
    }

    public function reschedule(BookingContext $context, $startsAt, $endsAt)
    {
        throw new BookingStateException('This booking is already checked in, so it cannot be changed.');
    }
}
