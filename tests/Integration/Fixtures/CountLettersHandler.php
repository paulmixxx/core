<?php

declare(strict_types=1);

namespace Paulmixxx\Core\Tests\Integration\Fixtures;

use Paulmixxx\Core\Application\Query\QueryHandlerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'messenger.bus.query')]
final readonly class CountLettersHandler implements QueryHandlerInterface
{
    public function __invoke(CountLettersQuery $query): int
    {
        return mb_strlen($query->word);
    }
}
