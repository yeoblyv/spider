<?php

declare(strict_types=1);

namespace Spider\Routing;

/**
 * Matches an incoming HTTP method and URI against the route collection.
 */
class Router
{
    private RouteCollection $routes;

    /** @var array<string,string[]> Cache of path => allowed methods. */
    private array $allowCache = [];

    public function __construct(RouteCollection $routes)
    {
        $this->routes = $routes;
    }

    public function match(string $method, string $path): ?Route
    {
        foreach ($this->routes->all() as $route) {
            if ($route->matches($method, $path)) {
                return $route;
            }
        }
        return null;
    }

    /**
     * Methods allowed for a path whose pattern matches but whose method did not
     * (used to build a 405 Allow header).
     *
     * @return string[] e.g. ['GET','POST']
     */
    public function getAllowedMethods(string $path): array
    {
        if (isset($this->allowCache[$path])) {
            return $this->allowCache[$path];
        }

        $allowed = [];
        foreach ($this->routes->all() as $route) {
            if ($route->matchesPath($path)) {
                foreach ($route->getHttpMethods() as $m) {
                    $allowed[$m] = true;
                }
            }
        }
        $this->allowCache[$path] = array_keys($allowed);
        return $this->allowCache[$path];
    }
}
