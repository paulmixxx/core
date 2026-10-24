<?php

declare(strict_types=1);

namespace Paulmixxx\Core\Testing;

use Paulmixxx\Core\Domain\Event\DomainEvent;
use Paulmixxx\Core\Domain\Event\EventDispatcher;
use PHPUnit\Framework\Assert;

final class CollectingEventDispatcher implements EventDispatcher
{
    /** @var DomainEvent[] */
    private array $events = [];

    public function dispatch(DomainEvent $event): void
    {
        $this->events[] = $event;
    }

    /** @return DomainEvent[] */
    public function getDispatched(): array
    {
        return $this->events;
    }

    /** @param class-string<DomainEvent> $eventClass */
    public function assertDispatched(string $eventClass): void
    {
        Assert::assertNotEmpty(
            $this->findByClass($eventClass),
            sprintf('Expected event [%s] was not dispatched.', $eventClass),
        );
    }

    /** @param class-string<DomainEvent> $eventClass */
    public function assertNotDispatched(string $eventClass): void
    {
        Assert::assertEmpty(
            $this->findByClass($eventClass),
            sprintf('Unexpected event [%s] was dispatched.', $eventClass),
        );
    }

    public function assertDispatchedCount(int $count): void
    {
        Assert::assertCount($count, $this->events);
    }

    /**
     * @param class-string<DomainEvent> $eventClass
     *
     * @return DomainEvent[]
     */
    public function findByClass(string $eventClass): array
    {
        return array_values(array_filter(
            $this->events,
            static fn (DomainEvent $e): bool => $e instanceof $eventClass,
        ));
    }

    public function reset(): void
    {
        $this->events = [];
    }
}
