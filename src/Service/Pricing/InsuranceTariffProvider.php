<?php

declare(strict_types=1);

namespace App\Service\Pricing;

use App\Exception\UnsupportedInsuranceSum;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class InsuranceTariffProvider
{
    /**
     * @param array<int|string, int|float|string> $tariffs
     */
    public function __construct(
        #[Autowire('%insurance.tariffs%')]
        private array $tariffs,
    ) {
    }

    public function getDailyCoefficient(int $insuranceSum): float
    {
        $coefficient = $this->tariffs[$insuranceSum] ?? null;

        if (null === $coefficient) {
            throw new UnsupportedInsuranceSum($insuranceSum);
        }

        return (float) $coefficient;
    }
}
