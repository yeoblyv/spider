<?php

declare(strict_types=1);

namespace Tests\Unit\Console\Command;

use PHPUnit\Framework\TestCase;
use Spider\Cache\ArrayCache;
use Spider\Console\Command\ContainerCacheCommand;
use Spider\Console\Command\ContainerClearCommand;
use Spider\Console\Input;
use Spider\Console\Output;
use Spider\Container\AutowiringCache;
use Spider\Container\Container;
use Spider\Http\HttpMethod;
use Spider\Routing\Route;
use Spider\Routing\RouteCollection;
use Tests\Fixtures\Clock\FixedClock;
use Tests\Fixtures\Container\Car;

final class ContainerCacheCommandTest extends TestCase
{
    private function consoleOutput(): Output
    {
        return new Output(fopen('php://memory', 'r+'), fopen('php://memory', 'r+'));
    }

    public function test_container_cache_warms_recipes_for_every_controller_route(): void
    {
        $cache = new AutowiringCache(new ArrayCache(new FixedClock()));
        $routes = new RouteCollection();
        $routes->add(Route::controller(HttpMethod::GET, '/car', Car::class, 'index'));

        $exit = (new ContainerCacheCommand(new Container(), $routes, $cache))->handle(new Input([]), $this->consoleOutput());

        self::assertSame(0, $exit);
        self::assertTrue($cache->has());
        self::assertArrayHasKey(Car::class, $cache->load());
    }

    public function test_non_controller_routes_are_not_seeded(): void
    {
        $cache = new AutowiringCache(new ArrayCache(new FixedClock()));
        $routes = new RouteCollection();
        $routes->add(Route::callback(HttpMethod::GET, '/ping', fn () => null));

        (new ContainerCacheCommand(new Container(), $routes, $cache))->handle(new Input([]), $this->consoleOutput());

        self::assertSame([], $cache->load());
    }

    public function test_container_clear_removes_a_stored_cache(): void
    {
        $cache = new AutowiringCache(new ArrayCache(new FixedClock()));
        $cache->store([Car::class => []]);

        $exit = (new ContainerClearCommand($cache))->handle(new Input([]), $this->consoleOutput());

        self::assertSame(0, $exit);
        self::assertFalse($cache->has());
    }
}
