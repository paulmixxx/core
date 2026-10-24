<?php

declare(strict_types=1);

namespace Paulmixxx\Core\Infrastructure\Http\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final readonly class MiddlewarePipeline implements RequestHandlerInterface
{
    private RequestHandlerInterface $head;

    /** @param list<MiddlewareInterface> $middlewares */
    public function __construct(array $middlewares, RequestHandlerInterface $finalHandler)
    {
        $handler = $finalHandler;

        foreach (array_reverse($middlewares) as $middleware) {
            $handler = new MiddlewareRequestHandler($middleware, $handler);
        }

        $this->head = $handler;
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        return $this->head->handle($request);
    }
}
