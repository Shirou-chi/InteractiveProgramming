<?php

/** Author: Low Jwen Siong (M3 Booking & Queue) */

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingParticipant;
use App\Models\OpenMatch;
use App\Models\Payment;
use App\Models\PaymentShare;
use App\Observers\NotificationCenter;
use App\States\BookingContext;
use Illuminate\Support\Facades\DB;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;

class OpenMatchSeats
{
    const DEADLINE_HOURS = 2;

    const REST_HOURS = 1;

    const SEAT_HOLD_MINUTES = 15;

    const MIN_SEAT_SEN = 200;

    public static function seatSen($amount, $pax)
    {
        return intdiv((int) round($amount * 100), $pax);
    }

    public static function hostSen($amount, $pax)
    {
        return (int) round($amount * 100) - self::seatSen($amount, $pax) * ($pax - 1);
    }

    public static function applies(Booking $booking, $amount)
    {
        $match = $booking->openMatch;

        return $match
            && $amount > 0
            && $booking->starts_at->gt(now()->addHours(self::DEADLINE_HOURS))
            && self::seatSen($amount, $match->target_pax) >= self::MIN_SEAT_SEN;
    }

    public static function releaseUnpaid()
    {
        $shares = PaymentShare::with('payment.booking')
            ->where('status', 'pending')
            ->where('created_at', '<=', now()->subMinutes(self::SEAT_HOLD_MINUTES))
            ->whereHas('payment.booking', function ($query) {
                $query->where('status', 'pending')->whereHas('openMatch');
            })
            ->get();

        foreach ($shares as $share) {
            if ($share->member_id != $share->payment->booking->member_id) {
                self::release($share);
            }
        }
    }

    public static function release(PaymentShare $share)
    {
        try {
            if (self::closeSession($share->reference)) {
                return false;
            }
        } catch (ApiErrorException $e) {
            report($e);

            return false;
        }

        DB::transaction(function () use ($share) {
            $fresh = PaymentShare::lockForUpdate()->find($share->id);

            if ($fresh->status !== 'pending') {
                return;
            }

            $fresh->update(['status' => 'expired']);
            BookingParticipant::where('booking_id', $share->payment->booking_id)->where('member_id', $share->member_id)->delete();
            OpenMatch::where('booking_id', $share->payment->booking_id)->where('status', 'closed')->update(['status' => 'open']);
        });

        return true;
    }

    public static function processDeadlines()
    {
        self::releaseUnpaid();

        $totals = ['cancelled' => 0, 'asked' => 0];

        $payments = Payment::with('booking.unit.facility', 'booking.member.user', 'booking.openMatch')
            ->where('type', 'booking')
            ->where('status', 'pending')
            ->where('due_at', '<=', now())
            ->whereHas('shares', function ($query) {
                $query->where('status', 'paid');
            })
            ->whereHas('booking', function ($query) {
                $query->where('status', 'pending')->whereHas('openMatch');
            })
            ->get();

        foreach ($payments as $payment) {
            $booking = $payment->booking;
            $restShare = $payment->shares()->where('member_id', $booking->member_id)->where('status', 'pending')->first();

            if ($restShare) {
                if ($payment->due_at->copy()->addHours(self::REST_HOURS)->lte(now()) && self::cancel($booking, 'The empty seats were not paid for in time')) {
                    $totals['cancelled']++;
                }

                continue;
            }

            if ($payment->shares()->where('status', 'pending')->exists()) {
                continue;
            }

            $paid = $payment->shares()->where('status', 'paid');

            if ($paid->count() < $booking->unit->min_pax) {
                if (self::cancel($booking, 'Fewer than ' . $booking->unit->min_pax . ' players joined')) {
                    $totals['cancelled']++;
                }

                continue;
            }

            $asked = DB::transaction(function () use ($payment, $booking) {
                $fresh = Payment::lockForUpdate()->find($payment->id);

                if ($fresh->status !== 'pending' || $fresh->shares()->where('status', 'pending')->exists()) {
                    return null;
                }

                $paid = $fresh->shares()->where('status', 'paid');

                if ($paid->count() < $booking->unit->min_pax) {
                    return null;
                }

                $restSen = (int) round($fresh->amount * 100) - (int) round($paid->sum('amount') * 100);
                $empty = $booking->openMatch->target_pax - $paid->count();
                $fresh->shares()->create(['member_id' => $booking->member_id, 'amount' => $restSen / 100, 'status' => 'pending']);

                return [$empty, $restSen / 100];
            });

            if ($asked) {
                $totals['asked']++;
                self::askHost($payment, $asked[0], $asked[1]);
            }
        }

        return $totals;
    }

    private static function cancel(Booking $booking, $reason)
    {
        $cancelled = DB::transaction(function () use ($booking) {
            $fresh = Booking::lockForUpdate()->find($booking->id);

            if (! $fresh || $fresh->status !== 'pending') {
                return false;
            }

            (new BookingContext($fresh))->cancel();

            return true;
        });

        if (! $cancelled) {
            return false;
        }

        try {
            RefundService::refundBooking($booking, $reason);
        } catch (\Throwable $e) {
            report($e);
        }

        $message = 'Your open match at ' . $booking->unit->facility->name . ' ' . $booking->unit->name . ' on ' . $booking->starts_at->format('D j M, H:i') . ' was cancelled. ' . $reason . '. Any payment is being refunded to the card it was paid with.';
        $users = $booking->bookingParticipants()->with('member.user')->get()->map(fn ($player) => $player->member->user)->prepend($booking->member->user);

        foreach ($users as $user) {
            NotificationCenter::send($user, 'booking_reminder', $message, route('booking.open-match'), [
                'forceEmail' => true,
                'emailSubject' => 'TAR UMT FBS: Open match cancelled',
                'heading' => 'Open match cancelled',
                'badge' => 'Cancelled',
                'badgeTone' => 'danger',
                'details' => EmailService::bookingDetails($booking),
                'reference' => EmailService::bookingReference($booking),
                'buttonText' => 'View open matches',
            ]);
        }

        return true;
    }

    private static function askHost(Payment $payment, $empty, $amount)
    {
        $booking = $payment->booking;
        $payBy = $payment->due_at->copy()->addHours(self::REST_HOURS);

        $message = 'Pay for ' . $empty . ' empty seat' . ($empty === 1 ? '' : 's') . ' RM' . number_format($amount, 2) . ' by ' . $payBy->format('D j M, H:i') . '.' . "\n\n"
            . 'Your open match at ' . $booking->unit->facility->name . ' ' . $booking->unit->name . ' on ' . $booking->starts_at->format('D j M, H:i') . ' has enough players but is not full. If you do not pay, the booking is cancelled and every player is refunded.';

        NotificationCenter::send(
            $booking->member->user,
            'split_request',
            $message,
            route('payment.split-status', ['payment' => $payment->id]),
            [
                'forceEmail' => true,
                'emailSubject' => 'TAR UMT FBS: Pay for the empty seats',
                'heading' => 'Pay for empty seats',
                'buttonText' => 'Pay for empty seats',
                'badge' => 'Action needed',
                'badgeTone' => 'warning',
            ],
        );
    }

    private static function closeSession($reference)
    {
        if (! $reference || ! config('services.stripe.secret')) {
            return false;
        }

        $stripe = new StripeClient(config('services.stripe.secret'));
        $session = $stripe->checkout->sessions->retrieve($reference);

        if ($session->status === 'open') {
            $session = $stripe->checkout->sessions->expire($reference);
        }

        return $session->status === 'complete' && $session->payment_status === 'paid';
    }
}
