<?php

declare(strict_types=1);

namespace App\Exception;

final class CurrencyRateUnavailable extends \RuntimeException
{
    public function __construct(
        string $message,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }
}
