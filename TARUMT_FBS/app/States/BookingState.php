<?php

/** Author: Low Jwen Siong (M3 Booking & Queue) */

namespace App\States;

interface BookingState
{
    public function status(): string;

    public function confirm(BookingContext $context);

    public function checkIn(BookingContext $context);

    public function markNoShow(BookingContext $context);

    public function cancel(BookingContext $context);

    public function reschedule(BookingContext $context, $startsAt, $endsAt);
}
