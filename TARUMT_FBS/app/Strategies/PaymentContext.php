<?php

namespace App\Strategies;

use App\Models\Payment;

class PaymentContext
{
    private $strategy;

    public function __construct(PaymentStrategy $strategy)
    {
        $this->strategy = $strategy;
    }

    public function setStrategy(PaymentStrategy $strategy): void
    {
        $this->strategy = $strategy;
    }

    public function executePayment(Payment $payment)
    {
        return $this->strategy->pay($payment);
    }
}
