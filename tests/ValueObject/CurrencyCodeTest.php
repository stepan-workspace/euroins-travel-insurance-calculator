<?php

declare(strict_types=1);

namespace App\Tests\ValueObject;

use App\ValueObject\CurrencyCode;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class CurrencyCodeTest extends TestCase
{
    public function testCreatesCurrencyCode(): void
    {
        $currency = CurrencyCode::fromString('EUR');

        self::assertSame('EUR', $currency->value);
    }

    public function testNormalizesCurrencyCodeToUppercase(): void
    {
        $currency = CurrencyCode::fromString('usd');

        self::assertSame('USD', $currency->value);
    }

    public function testRejectsInvalidCurrencyCode(): void
    {
        $this->expectException(InvalidArgumentException::class);

        CurrencyCode::fromString('EURO');
    }
}
