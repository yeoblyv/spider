<?php

declare(strict_types=1);

namespace Tests\Contract;

use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface as Psr11ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Spider\Container\Container;
use Spider\Container\ContainerException;
use Spider\Container\NotFoundException;

/**
 * Verifies Container conforms to PSR-11, independent of any Spider-specific
 * behavior (autowiring, tags, contextual bindings) covered elsewhere.
 */
final class ContainerPsr11Test extends TestCase
{
    public function test_container_implements_the_psr11_interface(): void
    {
        self::assertInstanceOf(Psr11ContainerInterface::class, new Container());
    }

    public function test_not_found_exception_implements_the_psr11_interface(): void
    {
        self::assertInstanceOf(NotFoundExceptionInterface::class, new NotFoundException());
    }

    public function test_container_exception_implements_the_psr11_interface(): void
    {
        self::assertInstanceOf(ContainerExceptionInterface::class, new ContainerException());
    }
}
