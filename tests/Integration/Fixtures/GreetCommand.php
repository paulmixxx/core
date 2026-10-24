<?php

declare(strict_types=1);

namespace Paulmixxx\Core\Tests\Integration\Fixtures;

use Paulmixxx\Core\Application\Command\CommandInterface;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class GreetCommand implements CommandInterface
{
    public function __construct(
        #[Assert\NotBlank]
        public string $name,
    ) {
    }
}
