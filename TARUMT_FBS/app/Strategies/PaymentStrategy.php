<?php

namespace App\Strategies;

use App\Models\Payment;

interface PaymentStrategy
{
    public function pay(Payment $payment);
}
