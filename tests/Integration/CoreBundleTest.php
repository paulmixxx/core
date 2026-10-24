<?php

declare(strict_types=1);

namespace Paulmixxx\Core\Tests\Integration;

use Paulmixxx\Core\Application\Command\CommandBusInterface;
use Paulmixxx\Core\Application\Query\QueryBusInterface;
use Paulmixxx\Core\Domain\Exception\ValidationException;
use Paulmixxx\Core\Tests\Integration\Fixtures\CountLettersQuery;
use Paulmixxx\Core\Tests\Integration\Fixtures\GreetCommand;
use Paulmixxx\Core\Tests\Integration\Fixtures\TestKernel;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class CoreBundleTest extends KernelTestCase
{
    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    public function testCommandBusReturnsHandlerResult(): void
    {
        $bus = $this->service(CommandBusInterface::class);

        self::assertSame('Hello, Paul', $bus->dispatch(new GreetCommand('Paul')));
    }

    public function testCommandBusValidatesCommand(): void
    {
        $bus = $this->service(CommandBusInterface::class);

        $this->expectException(ValidationException::class);
        $bus->dispatch(new GreetCommand(''));
    }

    public function testQueryBusReturnsHandlerResult(): void
    {
        $bus = $this->service(QueryBusInterface::class);

        self::assertSame(5, $bus->ask(new CountLettersQuery('hello')));
    }

    public function testCoreServicesAreWired(): void
    {
        foreach (TestKernel::EXPOSED_SERVICES as $id) {
            $this->service($id);
        }
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $id
     *
     * @return T
     */
    private function service(string $id): object
    {
        $service = self::getContainer()->get('test.'.$id);
        self::assertInstanceOf($id, $service);

        return $service;
    }
}
