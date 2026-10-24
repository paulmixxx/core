<?php

declare(strict_types=1);

namespace Paulmixxx\Core\Domain;

use Paulmixxx\Core\Domain\Event\DomainEvent;

abstract class AggregateRoot
{
    /** @var DomainEvent[] */
    private array $events = [];

    final protected function recordEvent(DomainEvent $event): void
    {
        $this->events[] = $event;
    }

    /** @return DomainEvent[] */
    final public function releaseEvents(): array
    {
        $events = $this->events;
        $this->events = [];

        return $events;
    }
}
