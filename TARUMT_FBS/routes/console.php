<?php

use App\Models\Payment;
use App\Services\EmailService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// M4: email members about payments that are due soon
Artisan::command('payments:remind', function () {
    $sent = 0;

    // Event bookings: the deposit and balance parts
    $parts = Payment::with('booking.unit.facility', 'booking.member.user')
        ->whereIn('type', ['deposit', 'balance'])
        ->where('status', 'pending')
        ->where('due_at', '>', now())
        ->whereHas('booking', function ($query) {
            $query->where('status', '!=', 'cancelled');
        })
        ->get();

    foreach ($parts as $payment) {
        $dueTomorrow = $payment->due_at->lte(now()->addDay())
            && (! $payment->last_reminded_at || $payment->last_reminded_at->lt($payment->due_at->copy()->subDay()));
        $dueIn3Days = $payment->due_at->lte(now()->addDays(3)) && ! $payment->last_reminded_at;

        if ($dueTomorrow) {
            $subject = 'Payment due within 24 hours';
        } elseif ($dueIn3Days) {
            $subject = 'Payment due within 3 days';
        } else {
            continue;
        }

        $booking = $payment->booking;
        $email = $booking->member->user->email;

        $message = 'Your ' . $payment->type . ' of RM' . number_format($payment->amount, 2) . ' for ' . $booking->purpose . ' is due soon.' . "\n\n"
            . 'Booking: ' . $booking->unit->facility->name . ' ' . $booking->unit->name . ', ' . $booking->starts_at->format('D j M, H:i') . "\n"
            . 'Due: ' . $payment->due_at->format('D j M, H:i');

        if (EmailService::send($email, $subject, $message, 'Pay now', url('/events/payment?booking=' . $booking->id))) {
            $payment->update(['last_reminded_at' => now()]);
            $this->line($subject . ': ' . $payment->type . ' #' . $payment->id . ' to ' . $email);
            $sent++;
        }
    }

    // Split bills: remind players who have not paid, 12 hours before the deadline
    $splits = Payment::with('booking.unit.facility', 'booking.member.user', 'shares.member.user')
        ->has('shares')
        ->where('status', 'pending')
        ->whereNull('last_reminded_at')
        ->where('due_at', '>', now())
        ->where('due_at', '<=', now()->addHours(12))
        ->whereHas('booking', function ($query) {
            $query->where('status', '!=', 'cancelled');
        })
        ->get();

    foreach ($splits as $payment) {
        $booking = $payment->booking;
        $sentForThis = 0;

        foreach ($payment->shares as $share) {
            if ($share->status !== 'pending' || $share->member_id === $booking->member_id) {
                continue;
            }

            $email = $share->member->user->email;

            $message = $booking->member->user->name . ' is still waiting for your share.' . "\n\n"
                . 'Booking: ' . $booking->unit->facility->name . ' ' . $booking->unit->name . ', ' . $booking->starts_at->format('D j M, H:i') . "\n"
                . 'Your share: RM' . number_format($share->amount, 2) . "\n"
                . 'Pay by: ' . $payment->due_at->format('D j M, H:i');

            if (EmailService::send($email, 'Split payment due soon', $message, 'Pay my share', url('/split/status?payment=' . $payment->id))) {
                $this->line('Split payment due soon: payment #' . $payment->id . ' to ' . $email);
                $sent++;
                $sentForThis++;
            }
        }

        if ($sentForThis > 0) {
            $payment->update(['last_reminded_at' => now()]);
        }
    }

    $this->info('Sent ' . $sent . ' reminder email(s).');
})->purpose('Email members about payments that are due soon');

Schedule::command('payments:remind')->hourly();
