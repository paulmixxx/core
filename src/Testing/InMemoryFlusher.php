<?php

declare(strict_types=1);

namespace Paulmixxx\Core\Testing;

use Paulmixxx\Core\Domain\Persistence\Flusher;

final class InMemoryFlusher implements Flusher
{
    private int $flushCount = 0;

    public function flush(): void
    {
        ++$this->flushCount;
    }

    public function getFlushCount(): int
    {
        return $this->flushCount;
    }
}
