<?php

declare(strict_types=1);

namespace App\ValueObject;

use DateTimeImmutable;
use InvalidArgumentException;

final readonly class InsurancePeriod
{
    private function __construct(
        public DateTimeImmutable $startDate,
        public DateTimeImmutable $endDate,
    ) {
    }

    public static function fromStrings(
        string $startDate,
        string $endDate,
    ): self {
        $start = self::parseDate($startDate);
        $end = self::parseDate($endDate);

        if ($start > $end) {
            throw new InvalidArgumentException(
                'Дата начала поездки не может быть позже даты окончания.',
            );
        }

        return new self($start, $end);
    }

    public function getDays(): int
    {
        return (int) $this->startDate->diff($this->endDate)->days + 1;
    }

    private static function parseDate(string $date): DateTimeImmutable
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $errors = DateTimeImmutable::getLastErrors();

        if (
            $parsed === false
            || ($errors !== false && (
                $errors['warning_count'] > 0
                || $errors['error_count'] > 0
            ))
            || $parsed->format('Y-m-d') !== $date
        ) {
            throw new InvalidArgumentException(
                sprintf('Некорректная дата: %s. Ожидается формат YYYY-MM-DD.', $date),
            );
        }

        return $parsed;
    }
}
