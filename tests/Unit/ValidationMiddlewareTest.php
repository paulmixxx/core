<?php

declare(strict_types=1);

namespace Paulmixxx\Core\Tests\Unit;

use Paulmixxx\Core\Application\Command\CommandInterface;
use Paulmixxx\Core\Domain\Exception\ValidationException;
use Paulmixxx\Core\Infrastructure\Messenger\Middleware\ValidationMiddleware;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validation;

final class ValidationMiddlewareTest extends TestCase
{
    public function testItPassesValidationWhenNoConstraints(): void
    {
        $validator = Validation::createValidatorBuilder()->getValidator();
        $middleware = new ValidationMiddleware($validator);

        $command = new class implements CommandInterface {
            public function __construct(
                public string $name = 'test',
            ) {
            }
        };

        $envelope = new Envelope($command);

        $nextMiddleware = $this->createMock(MiddlewareInterface::class);
        $nextMiddleware->expects(self::once())
            ->method('handle')
            ->with($envelope, self::anything())
            ->willReturn($envelope);

        $stack = $this->createMock(StackInterface::class);
        $stack->expects(self::once())
            ->method('next')
            ->willReturn($nextMiddleware);

        $result = $middleware->handle($envelope, $stack);

        self::assertSame($envelope, $result);
    }

    public function testItPassesValidationWhenConstraintsAreSatisfied(): void
    {
        $validator = Validation::createValidatorBuilder()
            ->enableAttributeMapping()
            ->getValidator();
        $middleware = new ValidationMiddleware($validator);

        $command = new class implements CommandInterface {
            public function __construct(
                #[Assert\NotBlank]
                #[Assert\Length(min: 3, max: 10)]
                public string $name = 'test',
            ) {
            }
        };

        $envelope = new Envelope($command);

        $nextMiddleware = $this->createMock(MiddlewareInterface::class);
        $nextMiddleware->expects(self::once())
            ->method('handle')
            ->with($envelope, self::anything())
            ->willReturn($envelope);

        $stack = $this->createMock(StackInterface::class);
        $stack->expects(self::once())
            ->method('next')
            ->willReturn($nextMiddleware);

        $result = $middleware->handle($envelope, $stack);

        self::assertSame($envelope, $result);
    }

    public function testItThrowsValidationExceptionWhenConstraintsAreViolated(): void
    {
        $validator = Validation::createValidatorBuilder()
            ->enableAttributeMapping()
            ->getValidator();
        $middleware = new ValidationMiddleware($validator);

        $command = new class implements CommandInterface {
            public function __construct(
                #[Assert\NotBlank(message: 'Name cannot be blank')]
                #[Assert\Length(min: 3, max: 10, minMessage: 'Name must be at least {{ limit }} characters')]
                public string $name = '',
            ) {
            }
        };

        $envelope = new Envelope($command);
        $stack = self::createStub(StackInterface::class);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Validation failed');

        $middleware->handle($envelope, $stack);
    }

    public function testItThrowsValidationExceptionWithMultipleFieldErrors(): void
    {
        $validator = Validation::createValidatorBuilder()
            ->enableAttributeMapping()
            ->getValidator();
        $middleware = new ValidationMiddleware($validator);

        $command = new class implements CommandInterface {
            public function __construct(
                #[Assert\NotBlank(message: 'Name cannot be blank')]
                public string $name = '',
                #[Assert\Positive(message: 'Age must be positive')]
                public int $age = -1,
            ) {
            }
        };

        $envelope = new Envelope($command);
        $stack = self::createStub(StackInterface::class);

        $this->expectException(ValidationException::class);

        $middleware->handle($envelope, $stack);
    }
}
