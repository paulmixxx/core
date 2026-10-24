<?php

declare(strict_types=1);

namespace Paulmixxx\Core\Infrastructure\Persistence;

use Doctrine\ORM\EntityManagerInterface;
use Paulmixxx\Core\Domain\Persistence\Flusher;

final readonly class DoctrineFlusher implements Flusher
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function flush(): void
    {
        $this->em->flush();
    }
}
