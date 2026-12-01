<?php

declare(strict_types=1);

namespace App\Tests\Service\Currency;

use App\Exception\CurrencyRateUnavailable;
use App\Service\Currency\CbrCurrencyRateProvider;
use App\ValueObject\CurrencyCode;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class CbrCurrencyRateProviderTest extends TestCase
{
    public function testReturnsCurrencyRate(): void
    {
        $provider = $this->createProvider($this->validXml());

        $rate = $provider->getRate(CurrencyCode::fromString('EUR'));

        self::assertSame(98.7654, $rate);
    }

    public function testDividesValueByNominal(): void
    {
        $xml = <<<'XML'
            <?xml version="1.0" encoding="windows-1251"?>
            <ValCurs Date="01.12.2026">
                <Valute ID="R01235">
                    <CharCode>USD</CharCode>
                    <Nominal>10</Nominal>
                    <Name>Доллар США</Name>
                    <Value>785,4321</Value>
                </Valute>
            </ValCurs>
            XML;

        $provider = $this->createProvider($xml);

        $rate = $provider->getRate(CurrencyCode::fromString('USD'));

        self::assertSame(78.5432, $rate);
    }

    public function testThrowsExceptionWhenCurrencyIsMissing(): void
    {
        $provider = $this->createProvider($this->validXml());

        $this->expectException(CurrencyRateUnavailable::class);

        $provider->getRate(CurrencyCode::fromString('USD'));
    }

    public function testThrowsExceptionWhenXmlIsInvalid(): void
    {
        $provider = $this->createProvider('<Invalid>');

        $this->expectException(CurrencyRateUnavailable::class);

        $provider->getRate(CurrencyCode::fromString('EUR'));
    }

    public function testThrowsExceptionWhenHttpStatusIsNotSuccessful(): void
    {
        $provider = $this->createProvider(
            $this->validXml(),
            statusCode: 503,
        );

        $this->expectException(CurrencyRateUnavailable::class);

        $provider->getRate(CurrencyCode::fromString('EUR'));
    }

    public function testThrowsExceptionWhenNominalIsInvalid(): void
    {
        $xml = <<<'XML'
            <?xml version="1.0" encoding="windows-1251"?>
            <ValCurs Date="01.12.2026">
                <Valute ID="R01239">
                    <CharCode>EUR</CharCode>
                    <Nominal>0</Nominal>
                    <Name>Евро</Name>
                    <Value>98,7654</Value>
                </Valute>
            </ValCurs>
            XML;

        $provider = $this->createProvider($xml);

        $this->expectException(CurrencyRateUnavailable::class);

        $provider->getRate(CurrencyCode::fromString('EUR'));
    }

    public function testThrowsExceptionWhenTransportFails(): void
    {
        $httpClient = new MockHttpClient(
            static function (): never {
                throw new TransportException('Connection failed.');
            },
        );

        $provider = new CbrCurrencyRateProvider($httpClient);

        $this->expectException(CurrencyRateUnavailable::class);

        $provider->getRate(CurrencyCode::fromString('EUR'));
    }

    public function testThrowsExceptionWhenCurrencyValueIsInvalid(): void
    {
        $xml = <<<'XML'
            <?xml version="1.0" encoding="windows-1251"?>
            <ValCurs Date="01.12.2026">
                <Valute ID="R01239">
                    <CharCode>EUR</CharCode>
                    <Nominal>1</Nominal>
                    <Name>Евро</Name>
                    <Value>invalid</Value>
                </Valute>
            </ValCurs>
            XML;

        $provider = $this->createProvider($xml);

        $this->expectException(CurrencyRateUnavailable::class);

        $provider->getRate(CurrencyCode::fromString('EUR'));
    }

    public function testThrowsExceptionWhenNominalIsMissing(): void
    {
        $xml = <<<'XML'
            <?xml version="1.0" encoding="windows-1251"?>
            <ValCurs Date="01.12.2026">
                <Valute ID="R01239">
                    <CharCode>EUR</CharCode>
                    <Name>Евро</Name>
                    <Value>98,7654</Value>
                </Valute>
            </ValCurs>
            XML;

        $provider = $this->createProvider($xml);

        $this->expectException(CurrencyRateUnavailable::class);

        $provider->getRate(CurrencyCode::fromString('EUR'));
    }

    public function testThrowsExceptionWhenXmlHasUnexpectedRootElement(): void
    {
        $xml = <<<'XML'
            <?xml version="1.0" encoding="windows-1251"?>
            <Currencies>
                <Valute>
                    <CharCode>EUR</CharCode>
                    <Nominal>1</Nominal>
                    <Value>98,7654</Value>
                </Valute>
            </Currencies>
            XML;

        $provider = $this->createProvider($xml);

        $this->expectException(CurrencyRateUnavailable::class);

        $provider->getRate(CurrencyCode::fromString('EUR'));
    }

    private function createProvider(
        string $xml,
        int $statusCode = 200,
    ): CbrCurrencyRateProvider {
        $response = new MockResponse($xml, [
            'http_code' => $statusCode,
        ]);

        return new CbrCurrencyRateProvider(
            new MockHttpClient($response),
        );
    }

    private function validXml(): string
    {
        return <<<'XML'
            <?xml version="1.0" encoding="windows-1251"?>
            <ValCurs Date="01.12.2026">
                <Valute ID="R01239">
                    <CharCode>EUR</CharCode>
                    <Nominal>1</Nominal>
                    <Name>Евро</Name>
                    <Value>98,7654</Value>
                </Valute>
            </ValCurs>
            XML;
    }
}
