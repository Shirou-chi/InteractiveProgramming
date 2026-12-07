<?php

namespace App\Strategies;

use App\Models\Payment;
use Stripe\StripeClient;

class StripeGrabPayPayment implements PaymentStrategy
{
    public function pay(Payment $payment)
    {
        $stripe = new StripeClient(config('services.stripe.secret'));

        $session = $stripe->checkout->sessions->create([
            'mode' => 'payment',
            'currency' => 'myr',
            'allowed_payment_method_types' => ['grabpay'],
            'line_items' => [
                [
                    'quantity' => 1,
                    'price_data' => [
                        'currency' => 'myr',
                        'unit_amount' => (int) round($payment->amount * 100),
                        'product_data' => ['name' => 'Booking #' . $payment->booking_id],
                    ],
                ],
            ],
            'metadata' => ['payment_id' => $payment->id],
            'client_reference_id' => $payment->id,
            'success_url' => route('payment.success') . '?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('payment.gateway', ['payment' => $payment->id]),
        ]);

        return $session;
    }
}
