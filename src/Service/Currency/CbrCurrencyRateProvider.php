<?php

declare(strict_types=1);

namespace App\Service\Currency;

use App\Exception\CurrencyRateUnavailable;
use App\ValueObject\CurrencyCode;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final readonly class CbrCurrencyRateProvider implements CurrencyRateProviderInterface
{
    private const string URL = 'https://www.cbr.ru/scripts/XML_daily.asp';

    public function __construct(
        private HttpClientInterface $httpClient,
    ) {
    }

    public function getRate(CurrencyCode $currency): float
    {
        try {
            $response = $this->httpClient->request('GET', self::URL);

            $statusCode = $response->getStatusCode();

            if ($statusCode !== 200) {
                throw new CurrencyRateUnavailable(
                    sprintf('ЦБ РФ вернул HTTP-статус %d.', $statusCode),
                );
            }

            $xml = $response->getContent(false);
        } catch (TransportExceptionInterface $exception) {
            throw new CurrencyRateUnavailable(
                'Не удалось получить курсы валют от ЦБ РФ.',
                $exception,
            );
        }

        $document = $this->parseXml($xml);

        foreach ($document->Valute as $valute) {
            if ((string) $valute->CharCode !== $currency->value) {
                continue;
            }

            return $this->calculateRate(
                (string) $valute->Nominal,
                (string) $valute->Value,
                $currency,
            );
        }

        throw new CurrencyRateUnavailable(
            sprintf('Курс валюты %s отсутствует в ответе ЦБ РФ.', $currency->value),
        );
    }

    private function parseXml(string $xml): \SimpleXMLElement
    {
        $previousErrorState = libxml_use_internal_errors(true);

        try {
            $document = simplexml_load_string(
                $xml,
                \SimpleXMLElement::class,
                LIBXML_NONET | LIBXML_NOBLANKS,
            );

            if ($document === false || $document->getName() !== 'ValCurs') {
                throw new CurrencyRateUnavailable(
                    'ЦБ РФ вернул некорректный XML с курсами валют.',
                );
            }

            return $document;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrorState);
        }
    }

    private function calculateRate(
        string $nominal,
        string $value,
        CurrencyCode $currency,
    ): float {
        $nominalValue = filter_var($nominal, FILTER_VALIDATE_INT);
        $rateValue = filter_var(
            str_replace(',', '.', trim($value)),
            FILTER_VALIDATE_FLOAT,
        );

        if (
            $nominalValue === false
            || $nominalValue <= 0
            || $rateValue === false
            || $rateValue <= 0
        ) {
            throw new CurrencyRateUnavailable(
                sprintf('ЦБ РФ вернул некорректный курс валюты %s.', $currency->value),
            );
        }

        return round($rateValue / $nominalValue, 4);
    }
}
