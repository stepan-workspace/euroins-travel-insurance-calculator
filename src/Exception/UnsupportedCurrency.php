<?php

declare(strict_types=1);

namespace App\Exception;

use DomainException;

final class UnsupportedCurrency extends DomainException
{
    public function __construct(string $currency)
    {
        parent::__construct(
            sprintf('Валюта %s не поддерживается.', $currency),
        );
    }
}
