<?php

declare(strict_types=1);

namespace Paulmixxx\Core\Tests\Unit;

use Paulmixxx\Core\Domain\Exception\ValidationException;
use PHPUnit\Framework\TestCase;

final class ValidationExceptionTest extends TestCase
{
    public function testItCanBeCreatedWithErrors(): void
    {
        $errors = [
            'name' => ['Name cannot be blank'],
            'age' => ['Age must be positive'],
        ];

        $exception = new ValidationException($errors);

        self::assertSame('Validation failed', $exception->getMessage());
        self::assertSame($errors, $exception->getErrors());
    }

    public function testItCanBeCreatedWithCustomMessage(): void
    {
        $errors = [
            'email' => ['Invalid email format'],
        ];

        $exception = new ValidationException($errors, 'Custom validation message');

        self::assertSame('Custom validation message', $exception->getMessage());
        self::assertSame($errors, $exception->getErrors());
    }

    public function testItCanBeCreatedWithEmptyErrors(): void
    {
        $errors = [];

        $exception = new ValidationException($errors);

        self::assertSame('Validation failed', $exception->getMessage());
        self::assertSame($errors, $exception->getErrors());
    }

    public function testItCanBeCreatedWithMultipleErrorsPerField(): void
    {
        $errors = [
            'password' => [
                'Password must be at least 8 characters',
                'Password must contain at least one uppercase letter',
                'Password must contain at least one number',
            ],
        ];

        $exception = new ValidationException($errors);

        self::assertSame($errors, $exception->getErrors());
    }
}
