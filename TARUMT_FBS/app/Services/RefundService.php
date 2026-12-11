<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

namespace App\Services;

use App\Models\Booking;
use App\Models\Member;
use App\Models\Payment;
use App\Models\PaymentShare;
use App\Models\Refund;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;

class RefundService
{
    const NO_STRIPE_MESSAGE = "Stripe isn't set up on this server, so refunds can't be sent yet.";

    public static function refundPayment(Payment $payment)
    {
        $stripe = self::stripeClient();

        if (! $stripe) {
            return ['ok' => false, 'message' => self::NO_STRIPE_MESSAGE];
        }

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

    public static function refundAmount(Payment $payment, float $amount, string $reason, ?string $requestId = null)
    {
        $result = DB::transaction(function () use ($payment, $amount, $reason, $requestId) {
            $payment = self::lockPayment($payment->id);

            $existing = $requestId ? Refund::where('request_id', $requestId)->first() : null;

            if ($existing && ! self::sameRequest($existing, $payment->id, $amount)) {
                return self::failure('request_reused', 'Request ID Already Used', $payment);
            }

            if ($existing) {
                return ['ok' => true, 'code' => 'ok', 'message' => 'Refund Processed', 'refund' => $existing, 'payment' => $payment, 'left' => self::amountLeft($payment), 'new' => false];
            }

            $stripe = self::stripeClient();

            if (! $stripe) {
                return self::failure('stripe', self::NO_STRIPE_MESSAGE, $payment);
            }

            if ($payment->method === 'split' || $payment->shares()->exists()) {
                return self::failure('not_refundable', "Partial refunds aren't supported for split payments.", $payment);
            }

            if (! in_array($payment->status, ['paid', 'partially_refunded'])) {
                return self::failure('not_refundable', 'Only paid payments can be refunded.', $payment);
            }

            $leftSen = (int) round(self::amountLeft($payment) * 100);
            $sen = (int) round($amount * 100);

            if ($sen <= 0) {
                return self::failure('invalid_amount', 'The refund amount must be more than RM0.00.', $payment);
            }

            if ($sen > $leftSen) {
                return self::failure('too_much', 'The refund is more than the RM' . number_format($leftSen / 100, 2) . ' left on this payment.', $payment);
            }

            $options = $requestId ? ['idempotency_key' => 'refund-api-' . $requestId] : [];

            try {
                $stripe->refunds->create(['payment_intent' => $payment->reference, 'amount' => $sen], $options);
            } catch (ApiErrorException $e) {
                report($e);

                return self::failure('stripe', $e->getMessage(), $payment);
            }

            $refund = Refund::create([
                'payment_id' => $payment->id,
                'request_id' => $requestId,
                'amount' => $sen / 100,
                'reason' => substr($reason, 0, 255),
                'status' => 'approved',
                'reviewed_by' => null,
                'requested_at' => now(),
            ]);

            $payment->update(['status' => $sen === $leftSen ? 'refunded' : 'partially_refunded']);

            return ['ok' => true, 'code' => 'ok', 'message' => 'Refund Processed', 'refund' => $refund, 'payment' => $payment, 'left' => ($leftSen - $sen) / 100, 'new' => true];
        });

        if ($result['ok'] && $result['new'] && $result['payment']->booking) {
            self::emailMember($result['payment']->booking, $result['payment']->booking->member, $result['refund']->amount);
        }

        return $result;
    }

    public static function approveRequest(Refund $refund, $adminId)
    {
        return DB::transaction(function () use ($refund, $adminId) {
            $payment = self::lockPayment($refund->payment_id);
            $refund->refresh();

            if ($refund->status !== 'pending') {
                return ['ok' => false, 'code' => 'not_refundable', 'message' => 'This refund request was already handled.'];
            }

            $unfinishedSplit = $payment->status === 'pending' && $payment->shares()->where('status', 'paid')->exists();

            if (! in_array($payment->status, ['paid', 'partially_refunded']) && ! $unfinishedSplit) {
                return ['ok' => false, 'code' => 'not_refundable', 'message' => 'This payment is no longer paid, so it cannot be refunded.'];
            }

            $changes = ['status' => 'approved', 'reviewed_by' => $adminId];

            if ($payment->status === 'partially_refunded') {
                $changes['amount'] = self::amountLeft($payment);
            }

            $result = self::refundPayment($payment);

            if (! $result['ok']) {
                return $result + ['code' => 'stripe'];
            }

            $refund->update($changes);

            return $result;
        });
    }

    public static function sameRequest(Refund $refund, $paymentId, $amount)
    {
        return $refund->payment_id == $paymentId && (int) round($refund->amount * 100) === (int) round($amount * 100);
    }

    public static function amountLeft(Payment $payment)
    {
        return round((float) $payment->amount - (float) $payment->refunds()->where('status', 'approved')->sum('amount'), 2);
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
                $query->whereIn('status', ['paid', 'partially_refunded'])
                    ->orWhere(function ($query) {
                        $query->where('status', 'pending')->whereHas('shares', function ($query) {
                            $query->where('status', 'paid');
                        });
                    });
            })
            ->get();

        foreach ($payments as $payment) {
            if ($payment->status !== 'partially_refunded' && $payment->refunds()->whereNull('payment_share_id')->where('status', 'approved')->exists()) {
                continue;
            }

            $left = self::amountLeft($payment);
            $result = self::refundPayment($payment);

            if (! $result['ok']) {
                $paidShares = $payment->shares()->where('status', 'paid')->sum('amount');
                self::createRefund($payment, $paidShares > 0 ? $paidShares : $left, $reason, 'pending');

                continue;
            }

            if (count($result['shares']) === 0) {
                if ($payment->type === 'equipment') {
                    $payment->rentalItems()->whereNull('return_status')->update(['return_status' => 'cancelled']);
                }

                self::createRefund($payment, $left, $reason, 'approved');
                self::emailMember($booking, $booking->member, $left);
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

    private static function lockPayment($paymentId)
    {
        return Payment::lockForUpdate()->find($paymentId);
    }

    private static function stripeClient()
    {
        if (! config('services.stripe.secret')) {
            Log::warning('Refund not sent: STRIPE_SECRET is empty. Add STRIPE_KEY and STRIPE_SECRET to local-dev/.env and restart the web container.');

            return null;
        }

        return new StripeClient(config('services.stripe.secret'));
    }

    private static function failure($code, $message, Payment $payment)
    {
        return ['ok' => false, 'code' => $code, 'message' => $message, 'refund' => null, 'payment' => $payment, 'left' => self::amountLeft($payment)];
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
