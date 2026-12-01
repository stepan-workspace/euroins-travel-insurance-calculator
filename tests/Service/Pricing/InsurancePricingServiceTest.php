<?php

declare(strict_types=1);

namespace App\Tests\Service\Pricing;

use App\Exception\UnsupportedInsuranceSum;
use App\Service\Pricing\Formula\DailyCoefficientFormula;
use App\Service\Pricing\InsurancePricingService;
use App\Service\Pricing\InsuranceTariffProvider;
use PHPUnit\Framework\TestCase;

final class InsurancePricingServiceTest extends TestCase
{
    public function testCalculatesPriceForSupportedInsuranceSum(): void
    {
        $service = new InsurancePricingService(
            new InsuranceTariffProvider([
                30000 => 0.6,
                50000 => 0.8,
            ]),
            new DailyCoefficientFormula(),
        );

        $price = $service->calculate(
            insuranceSum: 30000,
            tripDays: 10,
        );

        self::assertSame(6.0, $price->totalCost);
        self::assertSame(0.6, $price->dailyCoefficient);
    }

    public function testRejectsUnsupportedInsuranceSum(): void
    {
        $service = new InsurancePricingService(
            new InsuranceTariffProvider([
                30000 => 0.6,
                50000 => 0.8,
            ]),
            new DailyCoefficientFormula(),
        );

        $this->expectException(UnsupportedInsuranceSum::class);

        $service->calculate(
            insuranceSum: 100000,
            tripDays: 10,
        );
    }
}
