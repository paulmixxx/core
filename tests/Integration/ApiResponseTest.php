<?php

declare(strict_types=1);

namespace Paulmixxx\Core\Tests\Integration;

use Paulmixxx\Core\Tests\Integration\Fixtures\TestKernel;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;

final class ApiResponseTest extends KernelTestCase
{
    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    public function testItReturnsUnifiedValidationErrorsWhenEnabled(): void
    {
        $kernel = self::bootKernel(['environment' => 'test_unified_api']);
        $response = $kernel->handle(Request::create('/test-api/validation/json'));

        self::assertSame(422, $response->getStatusCode());
        self::assertSame('application/json', $response->headers->get('Content-Type'));
        self::assertSame(
            '{"success":false,"message":"Validation failed","data":null,"errors":{"name":["This value should not be blank."]}}',
            $response->getContent(),
        );
    }

    #[DataProvider('provideLegacyApiRequests')]
    public function testItRetainsTheLegacyValidationResponse(string $environment, string $format): void
    {
        $kernel = self::bootKernel(['environment' => $environment]);
        $response = $kernel->handle(Request::create('/test-api/validation/'.$format));

        self::assertSame(422, $response->getStatusCode());
        self::assertSame('{"errors":{"name":["This value should not be blank."]}}', $response->getContent());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideLegacyApiRequests(): iterable
    {
        yield 'disabled by default' => ['test', 'json'];
        yield 'route outside the JSON API' => ['test_unified_api', 'html'];
    }

    public function testItPreservesHttpStatusAndHeadersAndHidesServerErrorDetails(): void
    {
        $kernel = self::bootKernel(['environment' => 'test_unified_api']);
        $response = $kernel->handle(Request::create('/test-api/unavailable'));

        self::assertSame(503, $response->getStatusCode());
        self::assertSame('60', $response->headers->get('Retry-After'));
        self::assertSame(
            '{"success":false,"message":"Service Unavailable","data":null,"errors":null}',
            $response->getContent(),
        );
    }
}
