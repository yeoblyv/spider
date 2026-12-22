<?php

declare(strict_types=1);

namespace Tests\Unit\Routing;

use PHPUnit\Framework\TestCase;
use Spider\Http\HttpMethod;
use Spider\Routing\Route;
use Spider\Routing\RouteCollection;
use Spider\Routing\Router;
use Spider\Routing\RouterInterface;

final class RouterTest extends TestCase
{
    public function test_it_returns_a_route_match_with_independent_parameters(): void
    {
        $route = Route::callback(HttpMethod::GET, '/users/{id}', fn () => null);
        $router = self::routerFor($route);

        self::assertInstanceOf(RouterInterface::class, $router);
        $first = $router->match('GET', '/users/42');
        $second = $router->match('GET', '/users/7');

        self::assertNotNull($first);
        self::assertNotNull($second);
        self::assertNotSame($first, $second);
        self::assertSame($route, $first->getRoute());
        self::assertSame($route, $second->getRoute());
        self::assertSame(['id' => '42'], $first->getParams());
        self::assertSame(['id' => '7'], $second->getParams());
        self::assertSame('/users/{id}', $route->getPath());
    }

    public function test_it_matches_routes_across_nested_groups_without_changing_original_routes(): void
    {
        $original = Route::callback(HttpMethod::GET, '/users/{id:\d+}', fn () => null);
        $routes = new RouteCollection();
        $routes->group('/api', function (RouteCollection $api) use ($original): void {
            $api->group('/v1.0', static function (RouteCollection $v1) use ($original): void {
                $v1->add($original);
            });
            $api->add(Route::callback(HttpMethod::GET, '/status', fn () => null));
        });
        $router = new Router($routes);

        $user = $router->match('GET', '/api/v1.0/users/5');
        self::assertNotNull($user);
        self::assertSame(['id' => '5'], $user->getParams());
        self::assertSame('/users/{id:\d+}', $original->getPath());
        self::assertNotNull($router->match('GET', '/api/status'));
        self::assertNull($router->match('GET', '/api/v1x0/users/5'));
        self::assertNull($router->match('GET', '/api/v1.0/users/abc'));
        self::assertNull($router->match('GET', '/api/status/'));
    }

    public function test_it_reports_allowed_methods_and_rejects_mismatches(): void
    {
        $router = self::routerFor(Route::callback([HttpMethod::GET, HttpMethod::POST], '/users', fn () => null));

        self::assertNull($router->match('PUT', '/users'));
        self::assertNull($router->match('DELETE', '/users'));
        self::assertSame(['GET', 'HEAD', 'OPTIONS', 'POST'], $router->getAllowedMethods('/users'));
        self::assertSame([], $router->getAllowedMethods('/unknown'));
    }

    public function test_head_uses_get_unless_an_explicit_head_route_exists(): void
    {
        $get = Route::callback(HttpMethod::GET, '/feed/{id}', fn () => null);
        $router = self::routerFor($get);
        $fallback = $router->match('HEAD', '/feed/9');
        self::assertNotNull($fallback);
        self::assertSame($get, $fallback->getRoute());
        self::assertSame(['id' => '9'], $fallback->getParams());

        $head = Route::callback(HttpMethod::HEAD, '/feed/{id}', fn () => null);
        $routes = new RouteCollection();
        $routes->add($get);
        $routes->add($head);
        $explicit = (new Router($routes))->match('HEAD', '/feed/9');
        self::assertNotNull($explicit);
        self::assertSame($head, $explicit->getRoute());
    }

    public function test_head_does_not_fall_back_to_other_methods(): void
    {
        self::assertNull(self::routerFor(Route::callback(HttpMethod::POST, '/users', fn () => null))->match('HEAD', '/users'));
    }

    public function test_options_matches_only_an_explicit_options_route(): void
    {
        self::assertNull(self::routerFor(Route::callback(HttpMethod::GET, '/users', fn () => null))->match('OPTIONS', '/users'));
        self::assertNotNull(self::routerFor(Route::callback(HttpMethod::OPTIONS, '/users', fn () => null))->match('OPTIONS', '/users'));
    }

    public function test_allowed_methods_merge_routes_without_duplicates(): void
    {
        $routes = new RouteCollection();
        $routes->add(Route::callback(HttpMethod::POST, '/users', fn () => null));
        $routes->add(Route::callback([HttpMethod::GET, HttpMethod::HEAD, HttpMethod::OPTIONS], '/users', fn () => null));
        $routes->add(Route::callback(HttpMethod::DELETE, '/other', fn () => null));

        self::assertSame(['GET', 'HEAD', 'OPTIONS', 'POST'], (new Router($routes))->getAllowedMethods('/users'));
    }

    private static function routerFor(Route $route): Router
    {
        $routes = new RouteCollection();
        $routes->add($route);

        return new Router($routes);
    }
}
