<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

namespace App\Services;

use App\Models\Booking;
use App\Models\Member;
use App\Models\Payment;
use App\Models\PaymentShare;
use App\Models\Refund;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;

class RefundService
{
    public static function refundPayment(Payment $payment)
    {
        if (! config('services.stripe.secret')) {
            Log::warning('Refund not sent: STRIPE_SECRET is empty. Add STRIPE_KEY and STRIPE_SECRET to local-dev/.env and restart the web container.');

            return ['ok' => false, 'message' => "Stripe isn't set up on this server, so refunds can't be sent yet."];
        }

        $stripe = new StripeClient(config('services.stripe.secret'));
        $refundedShares = [];

        try {
            if ($payment->method === 'split' || $payment->status === 'pending') {
                foreach ($payment->shares()->where('status', 'paid')->get() as $share) {
                    $stripe->refunds->create(['payment_intent' => $share->reference]);
                    $share->update(['status' => 'refunded']);
                    $refundedShares[] = $share;
                }

                foreach ($payment->shares()->where('status', 'pending')->whereNotNull('reference')->get() as $share) {
                    try {
                        $session = $stripe->checkout->sessions->retrieve($share->reference);
                    } catch (ApiErrorException $e) {
                        report($e);

                        try {
                            $stripe->checkout->sessions->expire($share->reference);
                        } catch (ApiErrorException $e) {
                            report($e);
                        }

                        continue;
                    }

                    if ($session->status === 'complete' && $session->payment_status === 'paid') {
                        $stripe->refunds->create(['payment_intent' => $session->payment_intent]);
                        $share->update(['status' => 'refunded', 'reference' => $session->payment_intent, 'paid_at' => now()]);
                        $refundedShares[] = $share;
                    } elseif ($session->status === 'open') {
                        $stripe->checkout->sessions->expire($share->reference);
                    }
                }

                $payment->shares()->where('status', 'pending')->update(['status' => 'expired']);
            } else {
                $stripe->refunds->create(['payment_intent' => $payment->reference]);
            }
        } catch (ApiErrorException $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }

        $payment->update(['status' => 'refunded']);

        return ['ok' => true, 'shares' => $refundedShares];
    }

    public static function refundShare(PaymentShare $share, string $reason)
    {
        if (! config('services.stripe.secret')) {
            Log::warning('Refund not sent: STRIPE_SECRET is empty.');

            return false;
        }

        try {
            (new StripeClient(config('services.stripe.secret')))->refunds->create(['payment_intent' => $share->reference]);
        } catch (ApiErrorException $e) {
            report($e);

            return false;
        }

        $share->update(['status' => 'refunded']);
        self::createRefund($share->payment, $share->amount, $reason, 'approved', $share->id);
        self::emailMember($share->payment->booking, $share->member, $share->amount);

        return true;
    }

    public static function refundBooking(Booking $booking, string $reason)
    {
        $refunded = 0;

        $payments = $booking->payments()
            ->where('amount', '>', 0)
            ->where(function ($query) {
                $query->where('status', 'paid')
                    ->orWhere(function ($query) {
                        $query->where('status', 'pending')->whereHas('shares', function ($query) {
                            $query->where('status', 'paid');
                        });
                    });
            })
            ->get();

        foreach ($payments as $payment) {
            if ($payment->refunds()->whereNull('payment_share_id')->where('status', 'approved')->exists()) {
                continue;
            }

            $result = self::refundPayment($payment);

            if (! $result['ok']) {
                $left = $payment->shares()->where('status', 'paid')->sum('amount');
                self::createRefund($payment, $left > 0 ? $left : $payment->amount, $reason, 'pending');

                continue;
            }

            if (count($result['shares']) === 0) {
                if ($payment->type === 'equipment') {
                    $payment->rentalItems()->whereNull('return_status')->update(['return_status' => 'cancelled']);
                }

                self::createRefund($payment, $payment->amount, $reason, 'approved');
                self::emailMember($booking, $booking->member, $payment->amount);
            } else {
                $amount = 0;

                foreach ($result['shares'] as $share) {
                    $amount = $amount + $share->amount;
                    self::emailMember($booking, $share->member, $share->amount);
                }

                self::createRefund($payment, $amount, $reason, 'approved');
            }

            $refunded++;
        }

        return $refunded;
    }

    public static function hasOpenRefund(Payment $payment)
    {
        return $payment->refunds()->whereNull('payment_share_id')->whereIn('status', ['pending', 'approved'])->exists();
    }

    private static function createRefund(Payment $payment, $amount, $reason, $status, $shareId = null)
    {
        $request = $shareId ? null : $payment->refunds()->whereNull('payment_share_id')->where('status', 'pending')->first();

        if ($request) {
            $request->update(['amount' => $amount, 'status' => $status]);

            return;
        }

        Refund::create([
            'payment_id' => $payment->id,
            'payment_share_id' => $shareId,
            'amount' => $amount,
            'reason' => substr('Automatic: ' . $reason, 0, 255),
            'status' => $status,
            'reviewed_by' => null,
            'requested_at' => now(),
        ]);
    }

    private static function emailMember(Booking $booking, Member $member, $amount)
    {
        $place = $booking->unit->facility->name . ' ' . $booking->unit->name;
        $when = $booking->starts_at->format('D j M, H:i');

        EmailService::send(
            $member->user->email,
            'Your refund of RM' . number_format($amount, 2),
            'RM' . number_format($amount, 2) . ' for your booking at ' . $place . ' on ' . $when . ' has been refunded to your original payment method.',
            null,
            null,
            [
                'heading' => 'Refund sent',
                'badge' => 'Refunded',
                'badgeTone' => 'info',
                'details' => EmailService::bookingDetails($booking) + [
                    'Refund amount' => 'RM' . number_format($amount, 2),
                    'Refund status' => 'Sent to your original payment method',
                ],
                'reference' => EmailService::bookingReference($booking),
            ]
        );
    }
}
