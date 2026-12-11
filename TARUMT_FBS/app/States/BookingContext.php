<?php

/** Author: Low Jwen Siong (M3 Booking & Queue) */

namespace App\States;

use App\Models\Booking;
use App\Models\Payment;

class BookingContext
{
    private Booking $booking;

    private BookingState $state;

    public function __construct(Booking $booking)
    {
        $this->booking = $booking;
        $this->state = $this->stateFor($booking->status);
    }

    public function setState(BookingState $state)
    {
        $this->state = $state;
        $this->booking->status = $state->status();
        $this->booking->save();

        if ($state->status() === 'cancelled') {
            $this->expirePendingPayments();
        }
    }

    public function getBooking()
    {
        return $this->booking;
    }

    public function getStatus()
    {
        return $this->state->status();
    }

    public function confirm()
    {
        $this->state->confirm($this);
    }

    public function checkIn()
    {
        $this->state->checkIn($this);
    }

    public function markNoShow()
    {
        $this->state->markNoShow($this);
    }

    public function cancel()
    {
        $this->state->cancel($this);
    }

    public function reschedule($startsAt, $endsAt)
    {
        $this->state->reschedule($this, $startsAt, $endsAt);
    }

    private function expirePendingPayments()
    {
        $payments = $this->booking->payments()
            ->where('status', 'pending')
            ->whereDoesntHave('shares', function ($query) {
                $query->where('status', 'paid');
            })
            ->get();

        foreach ($payments as $payment) {
            if (Payment::whereKey($payment->id)->where('status', 'pending')->update(['status' => 'expired']) === 0) {
                continue;
            }

            $payment->shares()->where('status', 'pending')->update(['status' => 'expired']);
            $payment->rentalItems()->whereNull('return_status')->update(['return_status' => 'expired']);
        }
    }

    private function stateFor($status)
    {
        if ($status === 'pending') {
            return new PendingState();
        } elseif ($status === 'confirmed') {
            return new ConfirmedState();
        } elseif ($status === 'checked_in') {
            return new CheckedInState();
        } elseif ($status === 'no_show') {
            return new NoShowState();
        } elseif ($status === 'cancelled') {
            return new CancelledState();
        }

        throw new BookingStateException('Unknown booking status: ' . $status);
    }
}
