<?php

declare(strict_types=1);

namespace Tests\Unit\Routing;

use PHPUnit\Framework\TestCase;
use Spider\Cache\ArrayCache;
use Spider\Http\HttpMethod;
use Spider\Routing\HandlerType;
use Spider\Routing\Route;
use Spider\Routing\RouteCache;
use Spider\Routing\RouteCollection;
use Tests\Fixtures\Clock\FixedClock;

final class RouteCacheTest extends TestCase
{
    private RouteCache $routeCache;

    protected function setUp(): void
    {
        $this->routeCache = new RouteCache(new ArrayCache(new FixedClock()));
    }

    public function test_has_is_false_before_anything_is_stored(): void
    {
        self::assertFalse($this->routeCache->has());
    }

    public function test_a_stored_collection_can_be_loaded_back(): void
    {
        $routes = new RouteCollection();
        $routes->add(Route::controller(HttpMethod::GET, '/search', 'App\\Controllers\\SearchController', 'index'));
        $routes->add(new Route(HttpMethod::GET | HttpMethod::POST, '/login', HandlerType::SERVER, '/app/login.php'));

        $this->routeCache->store($routes);

        self::assertTrue($this->routeCache->has());
        $loaded = $this->routeCache->load();

        self::assertCount(2, $loaded->all());
    }

    public function test_loaded_routes_match_the_same_way_the_originals_did(): void
    {
        $routes = new RouteCollection();
        $routes->add(Route::controller(HttpMethod::GET, '/search', 'App\\Controllers\\SearchController', 'index'));

        $this->routeCache->store($routes);
        $loaded = $this->routeCache->load();

        $route = $loaded->all()[0];
        self::assertTrue($route->matches('GET', '/search'));
        self::assertFalse($route->matches('POST', '/search'));
        self::assertSame('App\\Controllers\\SearchController@index', $route->getTarget());
    }

    public function test_route_parameters_still_resolve_after_a_round_trip(): void
    {
        $routes = new RouteCollection();
        $routes->add(Route::controller(HttpMethod::GET, '/posts/{id}', 'App\\Controllers\\PostController', 'show'));

        $this->routeCache->store($routes);
        $loaded = $this->routeCache->load();

        $route = $loaded->all()[0];
        self::assertTrue($route->matches('GET', '/posts/42'));
        self::assertSame(['id' => '42'], $route->getParams());
    }

    public function test_a_group_prefixed_path_is_preserved(): void
    {
        $routes = new RouteCollection();
        $routes->group('/api/v1', function (RouteCollection $api) {
            $api->add(Route::controller(HttpMethod::GET, '/search', 'App\\Controllers\\SearchController', 'api'));
        });

        $this->routeCache->store($routes);
        $loaded = $this->routeCache->load();

        self::assertTrue($loaded->all()[0]->matches('GET', '/api/v1/search'));
    }

    public function test_storing_a_callback_route_is_rejected(): void
    {
        $routes = new RouteCollection();
        $routes->add(Route::callback(HttpMethod::GET, '/ping', fn () => null));

        $this->expectException(\RuntimeException::class);
        $this->routeCache->store($routes);
    }

    public function test_load_without_a_stored_cache_returns_an_empty_collection(): void
    {
        self::assertSame([], $this->routeCache->load()->all());
    }

    public function test_clear_removes_the_stored_cache(): void
    {
        $routes = new RouteCollection();
        $routes->add(Route::controller(HttpMethod::GET, '/search', 'App\\Controllers\\SearchController', 'index'));
        $this->routeCache->store($routes);

        $this->routeCache->clear();

        self::assertFalse($this->routeCache->has());
    }
}
