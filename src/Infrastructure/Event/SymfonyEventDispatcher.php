<?php

declare(strict_types=1);

namespace Paulmixxx\Core\Infrastructure\Event;

use Paulmixxx\Core\Domain\Event\DomainEvent;
use Paulmixxx\Core\Domain\Event\EventDispatcher;
use Symfony\Component\Messenger\MessageBusInterface;

final readonly class SymfonyEventDispatcher implements EventDispatcher
{
    public function __construct(private MessageBusInterface $eventBus)
    {
    }

    public function dispatch(DomainEvent $event): void
    {
        $this->eventBus->dispatch($event);
    }
}
