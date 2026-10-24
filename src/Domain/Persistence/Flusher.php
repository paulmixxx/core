<?php

declare(strict_types=1);

namespace Paulmixxx\Core\Domain\Persistence;

interface Flusher
{
    public function flush(): void;
}
