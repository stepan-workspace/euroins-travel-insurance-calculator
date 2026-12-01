<?php

declare(strict_types=1);

namespace App\Service\Pricing\Formula;

interface PricingFormulaInterface
{
    public function calculate(
        int $tripDays,
        float $dailyCoefficient,
    ): float;
}
