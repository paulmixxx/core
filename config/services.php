<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use GuzzleHttp\Psr7\HttpFactory;
use Paulmixxx\Core\Application\Command\CommandBusInterface;
use Paulmixxx\Core\Application\Query\QueryBusInterface;
use Paulmixxx\Core\CoreBundle;
use Paulmixxx\Core\Domain\Event\EventDispatcher;
use Paulmixxx\Core\Domain\Persistence\Flusher;
use Paulmixxx\Core\Domain\Service\Clock;
use Paulmixxx\Core\Infrastructure\Clock\SystemClock;
use Paulmixxx\Core\Infrastructure\Event\SymfonyEventDispatcher;
use Paulmixxx\Core\Infrastructure\Http\ApiExceptionListener;
use Paulmixxx\Core\Infrastructure\Http\Middleware\JsonBodyParserMiddleware;
use Paulmixxx\Core\Infrastructure\Http\PsrControllerDispatcher;
use Paulmixxx\Core\Infrastructure\Http\PsrJsonResponseFactory;
use Paulmixxx\Core\Infrastructure\Messenger\CommandBus;
use Paulmixxx\Core\Infrastructure\Messenger\Middleware\ValidationMiddleware;
use Paulmixxx\Core\Infrastructure\Messenger\QueryBus;
use Paulmixxx\Core\Infrastructure\Persistence\DoctrineFlusher;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\UploadedFileFactoryInterface;
use Symfony\Bridge\PsrHttpMessage\Factory\HttpFoundationFactory;
use Symfony\Bridge\PsrHttpMessage\Factory\PsrHttpFactory;

return static function (ContainerConfigurator $container): void {
    $services = $container->services()
        ->defaults()
            ->autowire()
            ->autoconfigure();

    $services->set(CommandBus::class)->arg('$commandBus', service(CoreBundle::COMMAND_BUS));
    $services->alias(CommandBusInterface::class, CommandBus::class);

    $services->set(QueryBus::class)->arg('$queryBus', service(CoreBundle::QUERY_BUS));
    $services->alias(QueryBusInterface::class, QueryBus::class);

    $services->set(SymfonyEventDispatcher::class)->arg('$eventBus', service(CoreBundle::EVENT_BUS));
    $services->alias(EventDispatcher::class, SymfonyEventDispatcher::class);

    $services->set(ValidationMiddleware::class);

    $services->set(DoctrineFlusher::class);
    $services->alias(Flusher::class, DoctrineFlusher::class);

    $services->set(SystemClock::class);
    $services->alias(Clock::class, SystemClock::class);

    // PSR-7 / PSR-15
    $services->set(HttpFactory::class);
    $services->alias(ResponseFactoryInterface::class, HttpFactory::class);
    $services->alias(StreamFactoryInterface::class, HttpFactory::class);
    $services->alias(ServerRequestFactoryInterface::class, HttpFactory::class);
    $services->alias(UploadedFileFactoryInterface::class, HttpFactory::class);

    $services->set(PsrHttpFactory::class)
        ->arg('$serverRequestFactory', service(HttpFactory::class))
        ->arg('$streamFactory', service(HttpFactory::class))
        ->arg('$uploadedFileFactory', service(HttpFactory::class))
        ->arg('$responseFactory', service(HttpFactory::class));
    $services->set(HttpFoundationFactory::class);

    $services->set(PsrJsonResponseFactory::class);
    $services->set(ApiExceptionListener::class);

    // Приоритет: чем выше, тем раньше выполняется (внешнее в цепочке)
    $services->set(JsonBodyParserMiddleware::class)->tag('psr15.middleware', ['priority' => 10]);

    $services->set(PsrControllerDispatcher::class)->arg('$middlewares', tagged_iterator('psr15.middleware'));
};
