<?php

declare(strict_types=1);

namespace Paulmixxx\Core\Domain\Event;

interface EventDispatcher
{
    public function dispatch(DomainEvent $event): void;
}
