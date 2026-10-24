<?php

declare(strict_types=1);

namespace Paulmixxx\Core\Infrastructure\Http\Middleware;

use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final readonly class JsonBodyParserMiddleware implements MiddlewareInterface
{
    public function __construct(
        private ResponseFactoryInterface $responseFactory,
        private StreamFactoryInterface $streamFactory,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (!str_contains($request->getHeaderLine('Content-Type'), 'application/json')) {
            return $handler->handle($request);
        }

        $rawBody = (string) $request->getBody();

        if ('' === $rawBody) {
            return $handler->handle($request->withAttribute('json', []));
        }

        $data = json_decode($rawBody, true);

        if (!is_array($data)) {
            $stream = $this->streamFactory->createStream((string) json_encode(['error' => 'Invalid JSON body']));

            return $this->responseFactory->createResponse(400)
                ->withHeader('Content-Type', 'application/json')
                ->withBody($stream);
        }

        return $handler->handle($request->withAttribute('json', $data));
    }
}
