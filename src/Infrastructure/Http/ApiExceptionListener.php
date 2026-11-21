<?php

declare(strict_types=1);

namespace Paulmixxx\Core\Infrastructure\Http;

use Paulmixxx\Core\Domain\Exception\ConflictException;
use Paulmixxx\Core\Domain\Exception\ForbiddenException;
use Paulmixxx\Core\Domain\Exception\NotFoundException;
use Paulmixxx\Core\Domain\Exception\UnauthorizedException;
use Paulmixxx\Core\Domain\Exception\ValidationException;
use Paulmixxx\Core\Http\ApiResponse;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;

#[AsEventListener(event: KernelEvents::EXCEPTION)]
final readonly class ApiExceptionListener
{
    public function __construct(
        private bool $unifiedApiResponses = false,
    ) {
    }

    public function __invoke(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();

        $statusCode = match (true) {
            $exception instanceof UnauthorizedException => Response::HTTP_UNAUTHORIZED,
            $exception instanceof NotFoundException => Response::HTTP_NOT_FOUND,
            $exception instanceof ForbiddenException => Response::HTTP_FORBIDDEN,
            $exception instanceof ConflictException => Response::HTTP_CONFLICT,
            $exception instanceof ValidationException => Response::HTTP_UNPROCESSABLE_ENTITY,
            default => null,
        };

        if (!$this->unifiedApiResponses || !$event->isMainRequest() || $event->isKernelTerminating()
            || 'json' !== $event->getRequest()->getRequestFormat()) {
            if (null !== $statusCode) {
                $body = $exception instanceof ValidationException
                    ? ['errors' => $exception->getErrors()]
                    : ['error' => $exception->getMessage()];

                $event->setResponse(new JsonResponse($body, $statusCode));
            }

            return;
        }

        $httpException = $exception instanceof HttpExceptionInterface ? $exception : null;
        $statusCode = $httpException?->getStatusCode() ?? $statusCode ?? Response::HTTP_INTERNAL_SERVER_ERROR;
        $message = $exception instanceof ValidationException ? 'Validation failed' : $exception->getMessage();
        if ($statusCode >= Response::HTTP_INTERNAL_SERVER_ERROR || '' === $message) {
            $message = Response::$statusTexts[$statusCode] ?? 'Unexpected error';
        }

        $event->setResponse(ApiResponse::error(
            $message,
            $statusCode,
            errors: $exception instanceof ValidationException ? $exception->getErrors() : null,
            headers: $httpException?->getHeaders() ?? [],
        ));
    }
}
