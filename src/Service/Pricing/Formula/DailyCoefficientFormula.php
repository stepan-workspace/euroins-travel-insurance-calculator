<?php

declare(strict_types=1);

namespace App\Service\Pricing\Formula;

use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(id: PricingFormulaInterface::class)]
final readonly class DailyCoefficientFormula implements PricingFormulaInterface
{
    public function calculate(
        int $tripDays,
        float $dailyCoefficient,
    ): float {
        return round($tripDays * $dailyCoefficient, 2);
    }
}
