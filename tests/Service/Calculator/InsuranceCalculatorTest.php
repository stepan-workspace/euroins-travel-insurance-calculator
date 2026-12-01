<?php

declare(strict_types=1);

namespace App\Tests\Service\Calculator;

use App\DTO\InsuranceCalculationRequest;
use App\Exception\UnsupportedCurrency;
use App\Service\Calculator\InsuranceCalculator;
use App\Service\Currency\CurrencyRateProviderInterface;
use App\Service\Pricing\Formula\DailyCoefficientFormula;
use App\Service\Pricing\InsurancePricingService;
use App\Service\Pricing\InsuranceTariffProvider;
use App\ValueObject\CurrencyCode;
use PHPUnit\Framework\TestCase;

final class InsuranceCalculatorTest extends TestCase
{
    public function testCalculatesInsuranceCostInCurrencyAndRubles(): void
    {
        $currencyRateProvider = $this->createMock(
            CurrencyRateProviderInterface::class,
        );

        $currencyRateProvider
            ->expects(self::once())
            ->method('getRate')
            ->with(self::callback(
                static fn (CurrencyCode $currency): bool => 'EUR' === $currency->value,
            ))
            ->willReturn(90.1234);

        $calculator = $this->createCalculator($currencyRateProvider);

        $result = $calculator->calculate(
            new InsuranceCalculationRequest(
                insuranceSum: 30000,
                startDate: '2026-12-01',
                endDate: '2026-12-05',
                currency: 'EUR',
            ),
        );

        self::assertSame(3.0, $result->totalCost);
        self::assertSame(270.37, $result->totalCostRub);
        self::assertSame(5, $result->tripDays);
        self::assertSame(0.6, $result->dailyCoefficient);
        self::assertSame(90.1234, $result->currencyRate);
        self::assertSame(30000, $result->insuranceSum);
    }

    public function testCalculatesOneDayTrip(): void
    {
        $currencyRateProvider = $this->createStub(
            CurrencyRateProviderInterface::class,
        );

        $currencyRateProvider
            ->method('getRate')
            ->willReturn(100.0);

        $calculator = $this->createCalculator($currencyRateProvider);

        $result = $calculator->calculate(
            new InsuranceCalculationRequest(
                insuranceSum: 50000,
                startDate: '2026-12-01',
                endDate: '2026-12-01',
                currency: 'USD',
            ),
        );

        self::assertSame(1, $result->tripDays);
        self::assertSame(0.8, $result->totalCost);
        self::assertSame(80.0, $result->totalCostRub);
    }

    public function testRejectsUnsupportedCurrencyBeforeRequestingRate(): void
    {
        $currencyRateProvider = $this->createMock(
            CurrencyRateProviderInterface::class,
        );

        $currencyRateProvider
            ->expects(self::never())
            ->method('getRate');

        $calculator = $this->createCalculator($currencyRateProvider);

        $this->expectException(UnsupportedCurrency::class);

        $calculator->calculate(
            new InsuranceCalculationRequest(
                insuranceSum: 30000,
                startDate: '2026-12-01',
                endDate: '2026-12-05',
                currency: 'GBP',
            ),
        );
    }

    private function createCalculator(
        CurrencyRateProviderInterface $currencyRateProvider,
    ): InsuranceCalculator {
        $pricingService = new InsurancePricingService(
            new InsuranceTariffProvider([
                30000 => 0.6,
                50000 => 0.8,
            ]),
            new DailyCoefficientFormula(),
        );

        return new InsuranceCalculator(
            $pricingService,
            $currencyRateProvider,
            ['EUR', 'USD'],
        );
    }
}
