<?php

declare(strict_types=1);

namespace Paulmixxx\Core\Http;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class ApiResponse
{
    private function __construct()
    {
    }

    public static function success(
        mixed $data = null,
        ?string $message = null,
        int $status = Response::HTTP_OK,
    ): JsonResponse {
        return self::create(true, $message, $data, null, $status);
    }

    /**
     * @param array<string, list<string>>|null   $errors
     * @param array<string, list<string>|string> $headers
     */
    public static function error(
        string $message,
        int $status,
        ?array $errors = null,
        array $headers = [],
    ): JsonResponse {
        return self::create(false, $message, null, $errors, $status, $headers);
    }

    /**
     * @param array<string, list<string>>|null   $errors
     * @param array<string, list<string>|string> $headers
     */
    private static function create(
        bool $success,
        ?string $message,
        mixed $data,
        ?array $errors,
        int $status,
        array $headers = [],
    ): JsonResponse {
        return new JsonResponse([
            'success' => $success,
            'message' => $message,
            'data' => $data,
            'errors' => null === $errors ? null : (object) $errors,
        ], $status, $headers);
    }
}
