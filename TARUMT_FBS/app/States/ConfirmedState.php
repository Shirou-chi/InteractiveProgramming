<?php

/** Author: Low Jwen Siong (M3 Booking & Queue) */

namespace App\States;

class ConfirmedState implements BookingState
{
    public function status(): string
    {
        return 'confirmed';
    }

    public function confirm(BookingContext $context)
    {
        throw new BookingStateException('This booking is already confirmed.');
    }

    public function checkIn(BookingContext $context)
    {
        $context->getBooking()->checked_in_at = now();
        $context->setState(new CheckedInState());
    }

    public function markNoShow(BookingContext $context)
    {
        $context->setState(new NoShowState());
    }

    public function cancel(BookingContext $context)
    {
        $context->setState(new CancelledState());
    }

    public function reschedule(BookingContext $context, $startsAt, $endsAt)
    {
        $context->getBooking()->starts_at = $startsAt;
        $context->getBooking()->ends_at = $endsAt;
        $context->setState(new ConfirmedState());
    }
}
