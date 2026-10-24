<?php

declare(strict_types=1);

namespace Paulmixxx\Core\Infrastructure\Http;

use Paulmixxx\Core\Domain\Exception\ConflictException;
use Paulmixxx\Core\Domain\Exception\ForbiddenException;
use Paulmixxx\Core\Domain\Exception\NotFoundException;
use Paulmixxx\Core\Domain\Exception\UnauthorizedException;
use Paulmixxx\Core\Domain\Exception\ValidationException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;

#[AsEventListener(event: KernelEvents::EXCEPTION)]
final readonly class ApiExceptionListener
{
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

        if (null === $statusCode) {
            return;
        }

        $body = $exception instanceof ValidationException
            ? ['errors' => $exception->getErrors()]
            : ['error' => $exception->getMessage()];

        $event->setResponse(new JsonResponse($body, $statusCode));
    }
}
