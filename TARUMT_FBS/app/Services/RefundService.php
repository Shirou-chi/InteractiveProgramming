<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\Refund;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;

class RefundService
{
    // Send the money back through Stripe. Returns ['ok' => true] or ['ok' => false, 'message' => '...'].
    public static function refundPayment(Payment $payment)
    {
        if (! config('services.stripe.secret')) {
            return ['ok' => false, 'message' => 'Stripe keys are not set. Add STRIPE_KEY and STRIPE_SECRET to local-dev/.env and restart the web container.'];
        }

        $stripe = new StripeClient(config('services.stripe.secret'));

        try {
            if ($payment->method === 'split') {
                // Mark each share right after its own refund, so a retry never refunds it twice.
                foreach ($payment->shares()->where('status', 'paid')->get() as $share) {
                    $stripe->refunds->create(['payment_intent' => $share->reference]);
                    $share->update(['status' => 'refunded']);
                }
            } else {
                $stripe->refunds->create(['payment_intent' => $payment->reference]);
            }
        } catch (ApiErrorException $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }

        $payment->update(['status' => 'refunded']);

        return ['ok' => true];
    }

    // Refund every paid payment of a booking. M3 calls this on cancel before cut-off, M2 on facility closure.
    // Returns how many payments were refunded. Failed ones become pending refunds for an admin to retry.
    public static function refundBooking(Booking $booking, string $reason)
    {
        $refunded = 0;

        foreach ($booking->payments()->where('status', 'paid')->get() as $payment) {
            if (self::hasOpenRefund($payment)) {
                continue;
            }

            $result = self::refundPayment($payment);

            if (! $result['ok']) {
                self::createRefund($payment, $reason, 'pending');

                continue;
            }

            self::createRefund($payment, $reason, 'approved');
            self::emailMember($booking, $payment);
            $refunded++;
        }

        return $refunded;
    }

    public static function hasOpenRefund(Payment $payment)
    {
        return $payment->refunds()->whereIn('status', ['pending', 'approved'])->exists();
    }

    private static function createRefund(Payment $payment, $reason, $status)
    {
        Refund::create([
            'payment_id' => $payment->id,
            'amount' => $payment->amount,
            'reason' => substr('Automatic: ' . $reason, 0, 255),
            'status' => $status,
            'reviewed_by' => null,
            'requested_at' => now(),
        ]);
    }

    private static function emailMember(Booking $booking, Payment $payment)
    {
        $place = $booking->unit->facility->name . ' ' . $booking->unit->name;
        $when = $booking->starts_at->format('D j M, H:i');

        EmailService::send(
            $booking->member->user->email,
            'Your refund of RM' . number_format($payment->amount, 2),
            'RM' . number_format($payment->amount, 2) . ' for your booking at ' . $place . ' on ' . $when . ' has been refunded to your original payment method.'
        );
    }
}
