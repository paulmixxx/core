<?php

declare(strict_types=1);

namespace Paulmixxx\Core\Tests\Integration\Fixtures;

use Paulmixxx\Core\Application\Query\QueryInterface;

final readonly class CountLettersQuery implements QueryInterface
{
    public function __construct(public string $word)
    {
    }
}
