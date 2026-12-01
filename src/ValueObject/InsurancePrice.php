<?php

declare(strict_types=1);

namespace App\ValueObject;

final readonly class InsurancePrice
{
    public function __construct(
        public float $totalCost,
        public float $dailyCoefficient,
    ) {
    }
}
