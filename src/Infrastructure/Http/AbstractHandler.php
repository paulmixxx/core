<?php

declare(strict_types=1);

namespace Paulmixxx\Core\Infrastructure\Http;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Webmozart\Assert\Assert;

abstract readonly class AbstractHandler implements RequestHandlerInterface
{
    public function __construct(private PsrJsonResponseFactory $jsonResponse)
    {
    }

    abstract public function handle(ServerRequestInterface $request): ResponseInterface;

    /** @return array<mixed, mixed> */
    protected function jsonBody(ServerRequestInterface $request): array
    {
        $data = $request->getAttribute('json', []);
        Assert::isArray($data);

        return $data;
    }

    protected function routeParam(ServerRequestInterface $request, string $name): string
    {
        $value = $request->getAttribute($name);
        Assert::string($value);

        return $value;
    }

    protected function queryParam(ServerRequestInterface $request, string $name, string $default): string
    {
        $value = $request->getQueryParams()[$name] ?? $default;
        Assert::string($value);

        return $value;
    }

    protected function cookie(ServerRequestInterface $request, string $name): string
    {
        $value = $request->getCookieParams()[$name] ?? '';

        return is_string($value) ? $value : '';
    }

    protected function isSecure(ServerRequestInterface $request): bool
    {
        return 'https' === $request->getUri()->getScheme();
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    protected function currentUser(ServerRequestInterface $request, string $class): object
    {
        $user = $request->getAttribute('current_user');
        Assert::isInstanceOf($user, $class);

        /** @phpstan-var T $user */
        return $user;
    }

    protected function json(mixed $data = null, int $status = 200): ResponseInterface
    {
        return $this->jsonResponse->create($data, $status);
    }
}
