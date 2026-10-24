<?php

declare(strict_types=1);

namespace Paulmixxx\Core\Infrastructure\Http\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Symfony\Bundle\SecurityBundle\Security;

final readonly class CurrentUserMiddleware implements MiddlewareInterface
{
    public function __construct(private Security $security)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $user = $this->security->getUser();

        if ($user instanceof \Symfony\Component\Security\Core\User\UserInterface) {
            $request = $request->withAttribute('current_user', $user);
        }

        return $handler->handle($request);
    }
}
