<?php

declare(strict_types=1);

namespace Tests\Unit\Container;

use PHPUnit\Framework\TestCase;
use Spider\Container\Container;

final class ContainerTest extends TestCase
{
    public function test_it_resolves_a_registered_service_lazily(): void
    {
        $container = new Container();
        $calls = 0;
        $container->set('service', function () use (&$calls) {
            $calls++;
            return new \stdClass();
        });

        self::assertSame(0, $calls);
        $container->get('service');
        self::assertSame(1, $calls);
    }

    public function test_it_shares_the_same_instance_by_default(): void
    {
        $container = new Container();
        $container->set('service', fn () => new \stdClass());

        self::assertSame($container->get('service'), $container->get('service'));
    }

    public function test_it_builds_a_new_instance_each_time_when_not_shared(): void
    {
        $container = new Container();
        $container->set('service', fn () => new \stdClass(), false);

        self::assertNotSame($container->get('service'), $container->get('service'));
    }

    public function test_it_throws_when_resolving_an_unregistered_service(): void
    {
        $container = new Container();

        $this->expectException(\RuntimeException::class);

        $container->get('missing');
    }

    public function test_has_reports_registered_services(): void
    {
        $container = new Container();

        self::assertFalse($container->has('service'));
        $container->set('service', fn () => new \stdClass());
        self::assertTrue($container->has('service'));
    }
}
