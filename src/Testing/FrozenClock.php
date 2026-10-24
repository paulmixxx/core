<?php

declare(strict_types=1);

namespace Paulmixxx\Core\Testing;

use Paulmixxx\Core\Domain\Service\Clock;

final readonly class FrozenClock implements Clock
{
    public function __construct(private \DateTimeImmutable $now)
    {
    }

    public function now(): \DateTimeImmutable
    {
        return $this->now;
    }
}
