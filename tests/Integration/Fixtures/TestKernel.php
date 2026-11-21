<?php

declare(strict_types=1);

namespace Paulmixxx\Core\Tests\Integration\Fixtures;

use Paulmixxx\Core\Application\Command\CommandBusInterface;
use Paulmixxx\Core\Application\Query\QueryBusInterface;
use Paulmixxx\Core\CoreBundle;
use Paulmixxx\Core\Domain\Event\EventDispatcher;
use Paulmixxx\Core\Domain\Service\Clock;
use Paulmixxx\Core\Infrastructure\Http\PsrControllerDispatcher;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

final class TestKernel extends Kernel
{
    use MicroKernelTrait;

    public const array EXPOSED_SERVICES = [
        CommandBusInterface::class,
        QueryBusInterface::class,
        EventDispatcher::class,
        Clock::class,
        PsrControllerDispatcher::class,
    ];

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new CoreBundle();
    }

    public function getProjectDir(): string
    {
        return \dirname(__DIR__, 3);
    }

    public function getCacheDir(): string
    {
        return $this->getProjectDir().'/var/cache/'.$this->environment;
    }

    public function getLogDir(): string
    {
        return $this->getProjectDir().'/var/log';
    }

    private function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', [
            'test' => true,
            'http_method_override' => false,
            'validation' => ['enabled' => true],
        ]);
        if ('test_unified_api' === $this->environment) {
            $container->extension('paulmixxx_core', ['unified_api_responses' => true]);
        }

        $services = $container->services();
        $services->defaults()->autowire()->autoconfigure();
        $services->set(GreetHandler::class);
        $services->set(CountLettersHandler::class);

        // Неиспользуемые приватные сервисы вырезаются при компиляции — открываем их тестам
        foreach (self::EXPOSED_SERVICES as $id) {
            $services->alias('test.'.$id, $id)->public();
        }
    }

    private function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->add('validation_error', '/test-api/validation/{_format}')
            ->controller([TestApiController::class, 'failValidation']);
        $routes->add('service_unavailable', '/test-api/unavailable')
            ->defaults(['_format' => 'json'])
            ->controller([TestApiController::class, 'failUnavailable']);
    }
}
