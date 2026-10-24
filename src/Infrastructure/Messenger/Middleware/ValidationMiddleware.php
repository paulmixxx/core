<?php

declare(strict_types=1);

namespace Paulmixxx\Core\Infrastructure\Messenger\Middleware;

use Paulmixxx\Core\Domain\Exception\ValidationException;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final readonly class ValidationMiddleware implements MiddlewareInterface
{
    public function __construct(
        private ValidatorInterface $validator,
    ) {
    }

    public function handle(Envelope $envelope, StackInterface $stack): Envelope
    {
        $message = $envelope->getMessage();

        $violations = $this->validator->validate($message);

        if ($violations->count() > 0) {
            $errors = [];

            foreach ($violations as $violation) {
                $propertyPath = $violation->getPropertyPath();
                $errors[$propertyPath][] = (string) $violation->getMessage();
            }

            throw new ValidationException($errors);
        }

        return $stack->next()->handle($envelope, $stack);
    }
}
