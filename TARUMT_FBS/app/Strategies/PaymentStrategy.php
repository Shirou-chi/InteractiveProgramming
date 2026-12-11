<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

namespace App\Strategies;

interface PaymentStrategy
{
    public function pay(float $amount, string $name, array $metadata);
}
