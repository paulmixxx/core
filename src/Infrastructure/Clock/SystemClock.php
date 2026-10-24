<?php

declare(strict_types=1);

namespace Paulmixxx\Core\Infrastructure\Clock;

use Paulmixxx\Core\Domain\Service\Clock;

final readonly class SystemClock implements Clock
{
    public function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable();
    }
}
