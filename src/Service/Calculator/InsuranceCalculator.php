<?php

declare(strict_types=1);

namespace App\Service\Calculator;

use App\DTO\InsuranceCalculationRequest;
use App\DTO\InsuranceCalculationResponse;
use App\Exception\UnsupportedCurrency;
use App\Service\Currency\CurrencyRateProviderInterface;
use App\Service\Pricing\InsurancePricingService;
use App\ValueObject\CurrencyCode;
use App\ValueObject\InsurancePeriod;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class InsuranceCalculator
{
    /**
     * @param list<string> $supportedCurrencies
     */
    public function __construct(
        private InsurancePricingService $pricingService,
        private CurrencyRateProviderInterface $currencyRateProvider,
        #[Autowire('%insurance.supported_currencies%')]
        private array $supportedCurrencies,
    ) {
    }

    public function calculate(
        InsuranceCalculationRequest $request,
    ): InsuranceCalculationResponse {
        $currency = CurrencyCode::fromString($request->currency);

        if (!in_array($currency->value, $this->supportedCurrencies, true)) {
            throw new UnsupportedCurrency($currency->value);
        }

        $period = InsurancePeriod::fromStrings(
            $request->startDate,
            $request->endDate,
        );

        $price = $this->pricingService->calculate(
            insuranceSum: $request->insuranceSum,
            tripDays: $period->getDays(),
        );

        $currencyRate = $this->currencyRateProvider->getRate($currency);

        return new InsuranceCalculationResponse(
            totalCost: $price->totalCost,
            totalCostRub: round($price->totalCost * $currencyRate, 2),
            tripDays: $period->getDays(),
            dailyCoefficient: $price->dailyCoefficient,
            currencyRate: round($currencyRate, 4),
            insuranceSum: $request->insuranceSum,
        );
    }
}
