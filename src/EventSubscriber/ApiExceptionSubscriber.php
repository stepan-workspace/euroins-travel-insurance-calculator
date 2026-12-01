<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use App\Exception\CurrencyRateUnavailable;
use App\Exception\UnsupportedCurrency;
use App\Exception\UnsupportedInsuranceSum;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Validator\Exception\ValidationFailedException;

final class ApiExceptionSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::EXCEPTION => 'onKernelException',
        ];
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        $request = $event->getRequest();

        if (!str_starts_with($request->getPathInfo(), '/api/')) {
            return;
        }

        $exception = $event->getThrowable();

        if ($exception instanceof CurrencyRateUnavailable) {
            $event->setResponse($this->createErrorResponse(
                503,
                'currency_rate_unavailable',
                'Не удалось получить актуальный курс валюты.',
            ));

            return;
        }

        if (
            $exception instanceof UnsupportedCurrency
            || $exception instanceof UnsupportedInsuranceSum
            || $exception instanceof \InvalidArgumentException
        ) {
            $event->setResponse($this->createErrorResponse(
                422,
                'invalid_calculation_parameters',
                $exception->getMessage(),
            ));

            return;
        }

        $validationException = $this->findValidationException($exception);

        if (null !== $validationException) {
            $details = [];

            foreach ($validationException->getViolations() as $violation) {
                $details[] = [
                    'field' => $violation->getPropertyPath(),
                    'message' => $violation->getMessage(),
                ];
            }

            $event->setResponse($this->createErrorResponse(
                422,
                'validation_failed',
                'Переданы некорректные данные.',
                $details,
            ));

            return;
        }

        if ($exception instanceof HttpExceptionInterface) {
            $statusCode = $exception->getStatusCode();

            $event->setResponse($this->createErrorResponse(
                $statusCode,
                'request_error',
                400 === $statusCode
                    ? 'Некорректный запрос.'
                    : 'Не удалось обработать запрос.',
            ));

            return;
        }

        $event->setResponse($this->createErrorResponse(
            500,
            'internal_server_error',
            'Внутренняя ошибка сервера.',
        ));
    }

    private function findValidationException(
        \Throwable $exception,
    ): ?ValidationFailedException {
        do {
            if ($exception instanceof ValidationFailedException) {
                return $exception;
            }

            $exception = $exception->getPrevious();
        } while (null !== $exception);

        return null;
    }

    /**
     * @param list<array{field: string, message: string}> $details
     */
    private function createErrorResponse(
        int $statusCode,
        string $code,
        string $message,
        array $details = [],
    ): JsonResponse {
        $error = [
            'code' => $code,
            'message' => $message,
        ];

        if ([] !== $details) {
            $error['details'] = $details;
        }

        return new JsonResponse(
            ['error' => $error],
            $statusCode,
        );
    }
}
