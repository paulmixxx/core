<?php

declare(strict_types=1);

namespace Paulmixxx\Core;

use Paulmixxx\Core\Infrastructure\Http\ApiExceptionListener;
use Paulmixxx\Core\Infrastructure\Http\Middleware\CurrentUserMiddleware;
use Paulmixxx\Core\Infrastructure\Messenger\Middleware\ValidationMiddleware;
use Symfony\Bundle\SecurityBundle\SecurityBundle;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;
use Symfony\Component\HttpKernel\KernelEvents;

final class CoreBundle extends AbstractBundle
{
    public const string COMMAND_BUS = 'messenger.bus.command';

    public const string QUERY_BUS = 'messenger.bus.query';

    public const string EVENT_BUS = 'messenger.bus.default';

    protected string $extensionAlias = 'paulmixxx_core';

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()->children()
            ->booleanNode('unified_api_responses')->defaultFalse();
    }

    public function prependExtension(ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $commandMiddleware = [ValidationMiddleware::class];
        if ($builder->hasExtension('doctrine')) {
            $commandMiddleware[] = 'doctrine_transaction';
        }

        $syncBus = static fn (array $middleware): array => [
            'default_middleware' => ['enabled' => true, 'allow_no_handlers' => false, 'allow_no_senders' => true],
            'middleware' => $middleware,
        ];

        $container->extension('framework', [
            'messenger' => [
                'default_bus' => self::EVENT_BUS,
                'buses' => [
                    self::EVENT_BUS => ['default_middleware' => true],
                    self::COMMAND_BUS => $syncBus($commandMiddleware),
                    self::QUERY_BUS => $syncBus([ValidationMiddleware::class]),
                ],
            ],
        ]);
    }

    /** @param array<mixed> $config */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->import('../config/services.php');

        if (true === $config['unified_api_responses']) {
            // Run after Symfony logs the exception and before it renders the error response.
            $container->services()->get(ApiExceptionListener::class)
                ->autoconfigure(false)
                ->arg('$unifiedApiResponses', true)
                ->tag('kernel.event_listener', ['event' => KernelEvents::EXCEPTION, 'priority' => -1]);
        }

        /** @var array<string, class-string> $bundles */
        $bundles = $builder->getParameter('kernel.bundles');
        if (in_array(SecurityBundle::class, $bundles, true)) {
            $container->services()->set(CurrentUserMiddleware::class)
                ->autowire()
                ->tag('psr15.middleware', ['priority' => 5]);
        }
    }
}
