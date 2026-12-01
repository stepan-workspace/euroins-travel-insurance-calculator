<?php

declare(strict_types=1);

namespace App\Tests\Service\Pricing;

use App\Exception\UnsupportedInsuranceSum;
use App\Service\Pricing\InsuranceTariffProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class InsuranceTariffProviderTest extends TestCase
{
    #[DataProvider('supportedTariffsProvider')]
    public function testReturnsDailyCoefficient(
        int $insuranceSum,
        float $expectedCoefficient,
    ): void {
        $provider = new InsuranceTariffProvider([
            30000 => 0.6,
            50000 => 0.8,
        ]);

        self::assertSame(
            $expectedCoefficient,
            $provider->getDailyCoefficient($insuranceSum),
        );
    }

    public function testThrowsExceptionForUnsupportedInsuranceSum(): void
    {
        $provider = new InsuranceTariffProvider([
            30000 => 0.6,
            50000 => 0.8,
        ]);

        $this->expectException(UnsupportedInsuranceSum::class);

        $provider->getDailyCoefficient(100000);
    }

    /**
     * @return iterable<string, array{int, float}>
     */
    public static function supportedTariffsProvider(): iterable
    {
        yield '30 000' => [30000, 0.6];
        yield '50 000' => [50000, 0.8];
    }
}
