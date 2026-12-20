<?php

declare(strict_types=1);

namespace Tests\Unit\Routing;

use PHPUnit\Framework\TestCase;
use Spider\Http\HttpMethod;
use Spider\Routing\HandlerType;
use Spider\Routing\Route;
use Spider\Routing\RouteCollection;
use Spider\Routing\Router;

final class RouterTest extends TestCase
{
    public function test_it_matches_a_route_by_method_and_path(): void
    {
        $router = $this->routerFor(HttpMethod::GET, '/users');

        self::assertNotNull($router->match('GET', '/users'));
    }

    public function test_it_extracts_path_parameters(): void
    {
        $routes = new RouteCollection();
        $routes->add(new Route(HttpMethod::GET, '/users/{id}', HandlerType::CALLBACK, '', 0, fn () => null));
        $router = new Router($routes);

        $route = $router->match('GET', '/users/42');

        self::assertNotNull($route);
        self::assertSame(['id' => '42'], $route->getParams());
    }

    public function test_it_matches_routes_across_nested_groups(): void
    {
        $routes = new RouteCollection();
        $routes->group('/api', function (RouteCollection $api): void {
            $api->group('/v1.0', function (RouteCollection $v1): void {
                $v1->add(Route::callback(HttpMethod::GET, '/users/{id:\d+}', fn () => null));
            });
            $api->add(Route::callback(HttpMethod::GET, '/status', fn () => null));
        });
        $router = new Router($routes);

        $user = $router->match('GET', '/api/v1.0/users/5');
        self::assertNotNull($user);
        self::assertSame(['id' => '5'], $user->getParams());
        self::assertNotNull($router->match('GET', '/api/status'));
        self::assertNull($router->match('GET', '/api/v1x0/users/5'));
        self::assertNull($router->match('GET', '/api/v1.0/users/abc'));
        self::assertNull($router->match('GET', '/api/status/'));
    }

    /** @dataProvider methodMismatchCases */
    public function test_it_reports_allowed_methods_on_method_mismatch(string $method): void
    {
        $router = $this->routerFor(HttpMethod::GET | HttpMethod::POST, '/users');

        self::assertNull($router->match($method, '/users'));
        self::assertSame(['GET', 'HEAD', 'OPTIONS', 'POST'], $router->getAllowedMethods('/users'));
    }

    /** @return iterable<string, array{0: string}> */
    public static function methodMismatchCases(): iterable
    {
        yield 'PUT' => ['PUT'];
        yield 'DELETE' => ['DELETE'];
    }

    public function test_it_returns_no_allowed_methods_for_an_unmatched_path(): void
    {
        $router = $this->routerFor(HttpMethod::GET, '/users');

        self::assertSame([], $router->getAllowedMethods('/unknown'));
    }

    public function test_head_falls_back_to_the_get_route(): void
    {
        $routes = new RouteCollection();
        $routes->add(new Route(HttpMethod::POST, '/users/{id}', HandlerType::CALLBACK, '', 0, fn () => null));
        $get = new Route(HttpMethod::GET, '/users/{id}', HandlerType::CALLBACK, '', 0, fn () => null);
        $routes->add($get);
        $router = new Router($routes);

        self::assertSame($get, $router->match('HEAD', '/users/7'));
        self::assertSame(['id' => '7'], $get->getParams());
    }

    public function test_an_explicit_head_route_wins_over_the_get_fallback(): void
    {
        $routes = new RouteCollection();
        $routes->add(new Route(HttpMethod::GET, '/feed', HandlerType::CALLBACK, '', 0, fn () => null));
        $head = new Route(HttpMethod::HEAD, '/feed', HandlerType::CALLBACK, '', 0, fn () => null);
        $routes->add($head);
        $router = new Router($routes);

        self::assertSame($head, $router->match('HEAD', '/feed'));
    }

    public function test_head_does_not_fall_back_to_other_methods(): void
    {
        $router = $this->routerFor(HttpMethod::POST, '/users');

        self::assertNull($router->match('HEAD', '/users'));
    }

    public function test_options_matches_only_an_explicit_options_route(): void
    {
        $router = $this->routerFor(HttpMethod::ANY, '/users');

        self::assertNull($router->match('OPTIONS', '/users'));
        self::assertNotNull($this->routerFor(HttpMethod::OPTIONS, '/users')->match('OPTIONS', '/users'));
    }

    public function test_allowed_methods_add_head_only_when_get_is_allowed(): void
    {
        $router = $this->routerFor(HttpMethod::POST, '/users');

        self::assertSame(['OPTIONS', 'POST'], $router->getAllowedMethods('/users'));
    }

    public function test_allowed_methods_merge_every_route_on_the_path_without_duplicates(): void
    {
        $routes = new RouteCollection();
        $routes->add(new Route(HttpMethod::POST, '/users', HandlerType::CALLBACK, '', 0, fn () => null));
        $routes->add(new Route(HttpMethod::GET | HttpMethod::HEAD | HttpMethod::OPTIONS, '/users', HandlerType::CALLBACK, '', 0, fn () => null));
        $routes->add(new Route(HttpMethod::DELETE, '/other', HandlerType::CALLBACK, '', 0, fn () => null));
        $router = new Router($routes);

        self::assertSame(['GET', 'HEAD', 'OPTIONS', 'POST'], $router->getAllowedMethods('/users'));
    }

    private function routerFor(int $methods, string $path): Router
    {
        $routes = new RouteCollection();
        $routes->add(new Route($methods, $path, HandlerType::CALLBACK, '', 0, fn () => null));

        return new Router($routes);
    }
}
