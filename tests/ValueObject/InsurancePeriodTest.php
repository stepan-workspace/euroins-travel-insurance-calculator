<?php

declare(strict_types=1);

namespace App\Tests\ValueObject;

use App\ValueObject\InsurancePeriod;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class InsurancePeriodTest extends TestCase
{
    public function testCalculatesDaysIncludingBothDates(): void
    {
        $period = InsurancePeriod::fromStrings(
            '2026-12-01',
            '2026-12-05',
        );

        self::assertSame(5, $period->getDays());
    }

    public function testSameStartAndEndDateIsOneDay(): void
    {
        $period = InsurancePeriod::fromStrings(
            '2026-12-01',
            '2026-12-01',
        );

        self::assertSame(1, $period->getDays());
    }

    #[DataProvider('invalidDatesProvider')]
    public function testRejectsInvalidDates(
        string $startDate,
        string $endDate,
    ): void {
        $this->expectException(\InvalidArgumentException::class);

        InsurancePeriod::fromStrings($startDate, $endDate);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function invalidDatesProvider(): iterable
    {
        yield 'impossible date' => ['2026-02-30', '2026-03-01'];
        yield 'wrong format' => ['01-12-2026', '2026-12-05'];
        yield 'start after end' => ['2026-12-10', '2026-12-05'];
    }
}
