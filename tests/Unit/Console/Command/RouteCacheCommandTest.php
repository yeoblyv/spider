<?php

declare(strict_types=1);

namespace Tests\Unit\Console\Command;

use PHPUnit\Framework\TestCase;
use Spider\Cache\ArrayCache;
use Spider\Console\Command\RouteCacheCommand;
use Spider\Console\Command\RouteClearCommand;
use Spider\Console\Input;
use Spider\Console\Output;
use Spider\Http\HttpMethod;
use Spider\Routing\Route;
use Spider\Routing\RouteCache;
use Spider\Routing\RouteCollection;
use Tests\Fixtures\Clock\FixedClock;

final class RouteCacheCommandTest extends TestCase
{
    private function consoleOutput(): Output
    {
        return new Output(fopen('php://memory', 'r+'), fopen('php://memory', 'r+'));
    }

    public function test_route_cache_stores_the_given_routes(): void
    {
        $cache = new RouteCache(new ArrayCache(new FixedClock()));
        $routes = new RouteCollection();
        $routes->add(Route::controller(HttpMethod::GET, '/search', 'App\\Controllers\\SearchController', 'index'));

        $exit = (new RouteCacheCommand($routes, $cache))->handle(new Input([]), $this->consoleOutput());

        self::assertSame(0, $exit);
        self::assertTrue($cache->has());
    }

    public function test_route_cache_reports_an_error_for_a_callback_route(): void
    {
        $cache = new RouteCache(new ArrayCache(new FixedClock()));
        $routes = new RouteCollection();
        $routes->add(Route::callback(HttpMethod::GET, '/ping', fn () => null));

        $exit = (new RouteCacheCommand($routes, $cache))->handle(new Input([]), $this->consoleOutput());

        self::assertSame(1, $exit);
        self::assertFalse($cache->has());
    }

    public function test_route_clear_removes_a_stored_cache(): void
    {
        $cache = new RouteCache(new ArrayCache(new FixedClock()));
        $routes = new RouteCollection();
        $routes->add(Route::controller(HttpMethod::GET, '/search', 'App\\Controllers\\SearchController', 'index'));
        $cache->store($routes);

        $exit = (new RouteClearCommand($cache))->handle(new Input([]), $this->consoleOutput());

        self::assertSame(0, $exit);
        self::assertFalse($cache->has());
    }
}
