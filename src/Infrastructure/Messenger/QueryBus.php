<?php

declare(strict_types=1);

namespace Paulmixxx\Core\Infrastructure\Messenger;

use Paulmixxx\Core\Application\Query\QueryBusInterface;
use Paulmixxx\Core\Application\Query\QueryInterface;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\HandledStamp;

/**
 * @implements QueryBusInterface<mixed>
 */
final readonly class QueryBus implements QueryBusInterface
{
    public function __construct(
        private MessageBusInterface $queryBus,
    ) {
    }

    public function ask(QueryInterface $query): mixed
    {
        try {
            $envelope = $this->queryBus->dispatch($query);

            /** @var HandledStamp|null $handledStamp */
            $handledStamp = $envelope->last(HandledStamp::class);

            if (!$handledStamp instanceof HandledStamp) {
                throw new \RuntimeException(sprintf('Query "%s" was not handled', $query::class));
            }

            return $handledStamp->getResult();
        } catch (HandlerFailedException $e) {
            throw $e->getPrevious() ?? $e;
        }
    }
}
