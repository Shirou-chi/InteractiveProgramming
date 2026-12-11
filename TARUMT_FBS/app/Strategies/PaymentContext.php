<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

namespace App\Strategies;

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

    public function executePayment(float $amount, string $name, array $metadata)
    {
        return $this->strategy->pay($amount, $name, $metadata);
    }
}
