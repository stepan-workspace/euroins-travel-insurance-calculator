<?php

declare(strict_types=1);

namespace App\Service\Currency;

use App\ValueObject\CurrencyCode;

interface CurrencyRateProviderInterface
{
    /**
     * Возвращает курс одной единицы валюты в рублях.
     */
    public function getRate(CurrencyCode $currency): float;
}
