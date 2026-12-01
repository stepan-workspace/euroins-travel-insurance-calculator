<?php

declare(strict_types=1);

namespace App\Service\Pricing;

use App\Service\Pricing\Formula\PricingFormulaInterface;
use App\ValueObject\InsurancePrice;

final readonly class InsurancePricingService
{
    public function __construct(
        private InsuranceTariffProvider $tariffProvider,
        private PricingFormulaInterface $formula,
    ) {
    }

    public function calculate(int $insuranceSum, int $tripDays): InsurancePrice
    {
        $dailyCoefficient = $this->tariffProvider->getDailyCoefficient(
            $insuranceSum,
        );

        $totalCost = $this->formula->calculate(
            $tripDays,
            $dailyCoefficient,
        );

        return new InsurancePrice(
            totalCost: $totalCost,
            dailyCoefficient: $dailyCoefficient,
        );
    }
}
