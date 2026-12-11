<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

namespace App\Strategies;

use App\Models\Member;
use Stripe\StripeClient;

class StripeGrabPayPayment implements PaymentStrategy
{
    public function pay(float $amount, string $name, array $metadata)
    {
        $stripe = new StripeClient(config('services.stripe.secret'));
        $email = Member::current()?->user->email;

        $session = $stripe->checkout->sessions->create([
            'mode' => 'payment',
            'currency' => 'myr',
            'allowed_payment_method_types' => ['grabpay'],
            'line_items' => [
                [
                    'quantity' => 1,
                    'price_data' => [
                        'currency' => 'myr',
                        'unit_amount' => (int) round($amount * 100),
                        'product_data' => ['name' => $name],
                    ],
                ],
            ],
            ...($email ? ['customer_email' => $email] : []),
            'metadata' => $metadata,
            'success_url' => route('payment.success') . '?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('payment.cancelled', $metadata),
        ]);

        return $session;
    }
}
