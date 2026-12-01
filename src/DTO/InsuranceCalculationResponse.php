<?php

declare(strict_types=1);

namespace App\DTO;

final readonly class InsuranceCalculationResponse
{
    public function __construct(
        public float $totalCost,
        public float $totalCostRub,
        public int $tripDays,
        public float $dailyCoefficient,
        public float $currencyRate,
        public int $insuranceSum,
    ) {
    }
}
