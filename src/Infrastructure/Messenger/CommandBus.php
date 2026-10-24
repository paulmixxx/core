<?php

declare(strict_types=1);

namespace Paulmixxx\Core\Infrastructure\Messenger;

use Paulmixxx\Core\Application\Command\CommandBusInterface;
use Paulmixxx\Core\Application\Command\CommandInterface;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\HandledStamp;

/**
 * Command Bus implementation using Symfony Messenger.
 * Dispatches commands synchronously.
 */
final readonly class CommandBus implements CommandBusInterface
{
    public function __construct(
        private MessageBusInterface $commandBus,
    ) {
    }

    public function dispatch(CommandInterface $command): mixed
    {
        try {
            $envelope = $this->commandBus->dispatch($command);

            $handledStamp = $envelope->last(HandledStamp::class);

            if (!$handledStamp instanceof HandledStamp) {
                throw new \RuntimeException(sprintf('Command "%s" was not handled', $command::class));
            }

            return $handledStamp->getResult();
        } catch (HandlerFailedException $e) {
            throw $e->getPrevious() ?? $e;
        }
    }
}
