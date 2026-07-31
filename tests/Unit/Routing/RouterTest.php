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

    /** @dataProvider methodMismatchCases */
    public function test_it_reports_allowed_methods_on_method_mismatch(string $method): void
    {
        $router = $this->routerFor(HttpMethod::GET | HttpMethod::POST, '/users');

        self::assertNull($router->match($method, '/users'));
        self::assertSame(['GET', 'POST'], $router->getAllowedMethods('/users'));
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

    private function routerFor(int $methods, string $path): Router
    {
        $routes = new RouteCollection();
        $routes->add(new Route($methods, $path, HandlerType::CALLBACK, '', 0, fn () => null));

        return new Router($routes);
    }
}
