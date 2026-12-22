<?php

declare(strict_types=1);

namespace Spider\Routing;

use Psr\Http\Server\MiddlewareInterface;

/**
 * Ordered collection of routes, with support for grouping a set of routes
 * under a shared path prefix and/or shared middleware — the mechanism behind
 * API versioning (e.g. a "/api/v1" group) and applying auth only to the
 * routes that need it (security-and-api-spec.md §I.9).
 */
class RouteCollection
{
    /** @var Route[] */
    private array $routes = [];

    public function add(Route $route): void
    {
        $this->routes[] = $route;
    }

    /**
     * Register routes under a shared prefix and/or middleware. Routes are
     * added to this collection as $callback runs; nesting group() calls
     * composes prefixes and middleware from the outside in.
     *
     * @param callable(RouteCollection): void $callback
     * @param MiddlewareInterface[]           $middleware
     */
    public function group(string $prefix, callable $callback, array $middleware = []): void
    {
        $inner = new self();
        $callback($inner);

        foreach ($inner->all() as $route) {
            $route = $route->withPrefix($prefix);
            if ($middleware) {
                $route = $route->withMiddleware(...$middleware);
            }
            $this->add($route);
        }
    }

    /** @return Route[] */
    public function all(): array
    {
        return $this->routes;
    }
}
