<?php

declare(strict_types=1);

namespace Paulmixxx\Core\Infrastructure\Http;

use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;

final readonly class PsrJsonResponseFactory
{
    public function __construct(
        private ResponseFactoryInterface $responseFactory,
        private StreamFactoryInterface $streamFactory,
    ) {
    }

    public function create(mixed $data = null, int $status = 200): ResponseInterface
    {
        $response = $this->responseFactory->createResponse($status);

        if (null === $data) {
            return $response;
        }

        $body = $this->streamFactory->createStream(json_encode($data, JSON_THROW_ON_ERROR));

        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withBody($body);
    }
}
