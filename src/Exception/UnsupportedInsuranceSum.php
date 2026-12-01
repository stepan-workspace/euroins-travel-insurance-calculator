<?php

declare(strict_types=1);

namespace App\Exception;

final class UnsupportedInsuranceSum extends \DomainException
{
    public function __construct(int $insuranceSum)
    {
        parent::__construct(
            sprintf('Страховая сумма %d не поддерживается.', $insuranceSum),
        );
    }
}
