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

        $services = $container->services();
        $services->defaults()->autowire()->autoconfigure();
        $services->set(GreetHandler::class);
        $services->set(CountLettersHandler::class);

        // Неиспользуемые приватные сервисы вырезаются при компиляции — открываем их тестам
        foreach (self::EXPOSED_SERVICES as $id) {
            $services->alias('test.'.$id, $id)->public();
        }
    }
}
