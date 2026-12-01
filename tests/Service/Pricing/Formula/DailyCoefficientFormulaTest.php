<?php

declare(strict_types=1);

namespace App\Tests\Service\Pricing\Formula;

use App\Service\Pricing\Formula\DailyCoefficientFormula;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DailyCoefficientFormulaTest extends TestCase
{
    #[DataProvider('calculationProvider')]
    public function testCalculatesInsuranceCost(
        int $tripDays,
        float $dailyCoefficient,
        float $expectedCost,
    ): void {
        $formula = new DailyCoefficientFormula();

        self::assertSame(
            $expectedCost,
            $formula->calculate($tripDays, $dailyCoefficient),
        );
    }

    /**
     * @return iterable<string, array{int, float, float}>
     */
    public static function calculationProvider(): iterable
    {
        yield 'one day, EUR tariff' => [1, 0.6, 0.6];
        yield 'five days, EUR tariff' => [5, 0.6, 3.0];
        yield 'ten days, USD tariff' => [10, 0.8, 8.0];
        yield 'fractional result' => [3, 0.67, 2.01];
    }
}
