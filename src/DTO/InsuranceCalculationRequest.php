<?php

declare(strict_types=1);

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class InsuranceCalculationRequest
{
    public function __construct(
        #[Assert\NotNull]
        #[Assert\Positive]
        public int $insuranceSum,

        #[Assert\NotBlank]
        #[Assert\Regex(
            pattern: '/^\d{4}-\d{2}-\d{2}$/',
            message: 'Дата начала поездки должна иметь формат YYYY-MM-DD.',
        )]
        public string $startDate,

        #[Assert\NotBlank]
        #[Assert\Regex(
            pattern: '/^\d{4}-\d{2}-\d{2}$/',
            message: 'Дата окончания поездки должна иметь формат YYYY-MM-DD.',
        )]
        public string $endDate,

        #[Assert\NotBlank]
        #[Assert\Regex(
            pattern: '/^[A-Z]{3}$/',
            message: 'Код валюты должен состоять из трёх заглавных латинских букв.',
        )]
        public string $currency,
    ) {
    }
}
