<?php

declare(strict_types=1);

namespace App\ValueObject;

use InvalidArgumentException;

final readonly class CurrencyCode
{
    private function __construct(
        public string $value,
    ) {
    }

    public static function fromString(string $value): self
    {
        $value = strtoupper(trim($value));

        if (!preg_match('/^[A-Z]{3}$/', $value)) {
            throw new InvalidArgumentException(
                'Код валюты должен состоять из трёх латинских букв.',
            );
        }

        return new self($value);
    }
}
