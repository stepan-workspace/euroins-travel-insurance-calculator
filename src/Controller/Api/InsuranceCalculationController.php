<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\DTO\InsuranceCalculationRequest;
use App\Service\Calculator\InsuranceCalculator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

final class InsuranceCalculationController extends AbstractController
{
    #[Route(
        '/api/insurance/calculate',
        name: 'api_insurance_calculate',
        methods: ['POST'],
        format: 'json',
    )]
    public function calculate(
        #[MapRequestPayload]
        InsuranceCalculationRequest $request,
        InsuranceCalculator $calculator,
    ): JsonResponse {
        return $this->json(
            $calculator->calculate($request),
            context: [
                'json_encode_options' => JSON_PRESERVE_ZERO_FRACTION,
            ],
        );
    }
}
