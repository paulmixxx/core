<?php

declare(strict_types=1);

namespace Paulmixxx\Core\Tests\Integration\Fixtures;

use Paulmixxx\Core\Application\Command\CommandHandlerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'messenger.bus.command')]
final readonly class GreetHandler implements CommandHandlerInterface
{
    public function __invoke(GreetCommand $command): string
    {
        return 'Hello, '.$command->name;
    }
}
