<?php

declare(strict_types=1);

namespace Paulmixxx\Core\Application\Command;

/**
 * Command Bus interface for dispatching commands.
 * Commands are dispatched synchronously and do not return values.
 */
interface CommandBusInterface
{
    /**
     * Dispatches a command to its handler.
     *
     * @param CommandInterface $command The command to dispatch
     */
    public function dispatch(CommandInterface $command): mixed;
}
