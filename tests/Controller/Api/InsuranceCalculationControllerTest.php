<?php

declare(strict_types=1);

namespace App\Tests\Controller\Api;

use App\Exception\CurrencyRateUnavailable;
use App\Service\Currency\CurrencyRateProviderInterface;
use App\ValueObject\CurrencyCode;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class InsuranceCalculationControllerTest extends WebTestCase
{
    public function testCalculatesInsurance(): void
    {
        $rateProvider = $this->createMock(CurrencyRateProviderInterface::class);

        $rateProvider
            ->expects(self::once())
            ->method('getRate')
            ->with(self::callback(
                static fn (CurrencyCode $currency): bool => 'EUR' === $currency->value,
            ))
            ->willReturn(90.1234);

        $client = static::createClient();

        static::getContainer()->set(
            CurrencyRateProviderInterface::class,
            $rateProvider,
        );

        $client->jsonRequest('POST', '/api/insurance/calculate', [
            'insuranceSum' => 30000,
            'startDate' => '2026-12-01',
            'endDate' => '2026-12-05',
            'currency' => 'EUR',
        ]);

        self::assertResponseIsSuccessful();

        $response = json_decode(
            $client->getResponse()->getContent(),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertSame(3.0, $response['totalCost']);
        self::assertSame(270.37, $response['totalCostRub']);
        self::assertSame(5, $response['tripDays']);
        self::assertSame(0.6, $response['dailyCoefficient']);
        self::assertSame(90.1234, $response['currencyRate']);
        self::assertSame(30000, $response['insuranceSum']);
    }

    public function testReturnsValidationErrorsForInvalidData(): void
    {
        $client = static::createClient();

        $client->jsonRequest('POST', '/api/insurance/calculate', [
            'insuranceSum' => 0,
            'startDate' => '2026-12-01',
            'endDate' => '2026-12-05',
            'currency' => 'EUR',
        ]);

        self::assertResponseStatusCodeSame(422);

        $response = json_decode(
            $client->getResponse()->getContent(),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertSame(
            'validation_failed',
            $response['error']['code'],
        );

        self::assertNotEmpty($response['error']['details']);
    }

    public function testReturnsErrorForUnsupportedCurrency(): void
    {
        $rateProvider = $this->createMock(CurrencyRateProviderInterface::class);

        $rateProvider
            ->expects(self::never())
            ->method('getRate');

        $client = static::createClient();

        static::getContainer()->set(
            CurrencyRateProviderInterface::class,
            $rateProvider,
        );

        $client->jsonRequest('POST', '/api/insurance/calculate', [
            'insuranceSum' => 30000,
            'startDate' => '2026-12-01',
            'endDate' => '2026-12-05',
            'currency' => 'GBP',
        ]);

        self::assertResponseStatusCodeSame(422);

        $response = json_decode(
            $client->getResponse()->getContent(),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertSame(
            'invalid_calculation_parameters',
            $response['error']['code'],
        );
    }

    public function testReturnsServiceUnavailableWhenCurrencyRateCannotBeReceived(): void
    {
        $rateProvider = $this->createMock(CurrencyRateProviderInterface::class);

        $rateProvider
            ->expects(self::once())
            ->method('getRate')
            ->willThrowException(
                new CurrencyRateUnavailable('CBR is unavailable.'),
            );

        $client = static::createClient();

        static::getContainer()->set(
            CurrencyRateProviderInterface::class,
            $rateProvider,
        );

        $client->jsonRequest('POST', '/api/insurance/calculate', [
            'insuranceSum' => 30000,
            'startDate' => '2026-12-01',
            'endDate' => '2026-12-05',
            'currency' => 'EUR',
        ]);

        self::assertResponseStatusCodeSame(503);

        $response = json_decode(
            $client->getResponse()->getContent(),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertSame(
            'currency_rate_unavailable',
            $response['error']['code'],
        );
    }

    public function testReturnsBadRequestForMalformedJson(): void
    {
        $client = static::createClient();

        $client->request(
            'POST',
            '/api/insurance/calculate',
            server: [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json',
            ],
            content: '{"insuranceSum":',
        );

        self::assertResponseStatusCodeSame(400);

        $response = json_decode(
            $client->getResponse()->getContent(),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertSame(
            'request_error',
            $response['error']['code'],
        );
    }

    public function testReturnsErrorForUnsupportedInsuranceSum(): void
    {
        $client = static::createClient();

        $client->jsonRequest('POST', '/api/insurance/calculate', [
            'insuranceSum' => 100000,
            'startDate' => '2026-12-01',
            'endDate' => '2026-12-05',
            'currency' => 'EUR',
        ]);

        self::assertResponseStatusCodeSame(422);

        $response = json_decode(
            $client->getResponse()->getContent(),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertSame(
            'invalid_calculation_parameters',
            $response['error']['code'],
        );
    }

    public function testReturnsErrorWhenStartDateIsLaterThanEndDate(): void
    {
        $client = static::createClient();

        $client->jsonRequest('POST', '/api/insurance/calculate', [
            'insuranceSum' => 30000,
            'startDate' => '2026-12-10',
            'endDate' => '2026-12-05',
            'currency' => 'EUR',
        ]);

        self::assertResponseStatusCodeSame(422);

        $response = json_decode(
            $client->getResponse()->getContent(),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertSame(
            'invalid_calculation_parameters',
            $response['error']['code'],
        );
    }

    public function testReturnsErrorForInvalidCalendarDate(): void
    {
        $client = static::createClient();

        $client->jsonRequest('POST', '/api/insurance/calculate', [
            'insuranceSum' => 30000,
            'startDate' => '2026-02-30',
            'endDate' => '2026-03-05',
            'currency' => 'EUR',
        ]);

        self::assertResponseStatusCodeSame(422);

        $response = json_decode(
            $client->getResponse()->getContent(),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertSame(
            'invalid_calculation_parameters',
            $response['error']['code'],
        );
    }

    public function testReturnsUnprocessableContentWhenRequiredFieldIsMissing(): void
    {
        $client = static::createClient();

        $client->jsonRequest('POST', '/api/insurance/calculate', [
            'startDate' => '2026-12-01',
            'endDate' => '2026-12-05',
            'currency' => 'EUR',
        ]);

        self::assertResponseStatusCodeSame(422);
    }

    public function testReturnsUnprocessableContentWhenFieldHasInvalidType(): void
    {
        $client = static::createClient();

        $client->jsonRequest('POST', '/api/insurance/calculate', [
            'insuranceSum' => 'not-a-number',
            'startDate' => '2026-12-01',
            'endDate' => '2026-12-05',
            'currency' => 'EUR',
        ]);

        self::assertResponseStatusCodeSame(422);
    }
}
