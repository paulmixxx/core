<?php

declare(strict_types=1);

namespace Paulmixxx\Core\Tests\Integration\Fixtures;

use Paulmixxx\Core\Domain\Exception\ValidationException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

final class TestApiController
{
    public function failValidation(): never
    {
        throw new ValidationException(['name' => ['This value should not be blank.']]);
    }

    public function failUnavailable(): never
    {
        throw new ServiceUnavailableHttpException(60, 'Private maintenance details');
    }
}
