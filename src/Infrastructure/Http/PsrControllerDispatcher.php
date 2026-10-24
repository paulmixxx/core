<?php

declare(strict_types=1);

namespace Paulmixxx\Core\Infrastructure\Http;

use Paulmixxx\Core\Infrastructure\Http\Middleware\MiddlewarePipeline;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Symfony\Bridge\PsrHttpMessage\Factory\HttpFoundationFactory;
use Symfony\Bridge\PsrHttpMessage\Factory\PsrHttpFactory;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\KernelEvents;

#[AsEventListener(event: KernelEvents::CONTROLLER)]
final readonly class PsrControllerDispatcher
{
    /** @param iterable<MiddlewareInterface> $middlewares */
    public function __construct(
        private iterable $middlewares,
        private PsrHttpFactory $psrHttpFactory,
        private HttpFoundationFactory $httpFoundationFactory,
    ) {
    }

    public function __invoke(ControllerEvent $event): void
    {
        $controller = $event->getController();

        if (!is_array($controller) || !($controller[0] instanceof RequestHandlerInterface)) {
            return;
        }

        $handler = $controller[0];
        $symfonyRequest = $event->getRequest();

        $event->setController(function () use ($handler, $symfonyRequest): Response {
            $psrRequest = $this->psrHttpFactory->createRequest($symfonyRequest);

            foreach ($symfonyRequest->attributes->all() as $key => $value) {
                if (!str_starts_with($key, '_')) {
                    $psrRequest = $psrRequest->withAttribute($key, $value);
                }
            }

            /** @var list<MiddlewareInterface> $middlewares */
            $middlewares = iterator_to_array($this->middlewares);
            $pipeline = new MiddlewarePipeline($middlewares, $handler);
            $psrResponse = $pipeline->handle($psrRequest);

            return $this->httpFoundationFactory->createResponse($psrResponse);
        });
    }
}
