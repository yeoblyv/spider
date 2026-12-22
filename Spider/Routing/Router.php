<?php

declare(strict_types=1);

namespace Spider\Routing;

use Spider\Http\HttpMethod;

/**
 * Matches an incoming HTTP method and URI against the route collection.
 */
class Router implements RouterInterface
{
    private RouteCollection $routes;

    /** @var array<string,string[]> Cache of path => allowed methods. */
    private array $allowCache = [];

    public function __construct(RouteCollection $routes)
    {
        $this->routes = $routes;
    }

    /** The first matching route. An explicit HEAD route takes precedence over GET. */
    public function match(string $method, string $path): ?RouteMatch
    {
        if (strtoupper($method) === 'HEAD') {
            foreach ($this->routes->all() as $route) {
                if (!in_array(HttpMethod::HEAD, $route->getMethods(), true)) {
                    continue;
                }
                $params = $route->match($method, $path);
                if ($params !== null) {
                    return new RouteMatch($route, $params);
                }
            }
        }

        return $this->find($method, $path);
    }

    /**
     * Methods the path answers, sorted, for the Allow header of 405 and
     * OPTIONS responses: those of every route whose pattern matches, plus
     * OPTIONS, and HEAD when GET is allowed. Empty when no route matches.
     *
     * @return string[] e.g. ['GET','HEAD','OPTIONS','POST']
     */
    public function getAllowedMethods(string $path): array
    {
        if (isset($this->allowCache[$path])) {
            return $this->allowCache[$path];
        }

        $allowed = [];
        $matched = false;
        foreach ($this->routes->all() as $route) {
            if ($route->matchesPath($path)) {
                $matched = true;
                foreach ($route->getHttpMethods() as $m) {
                    $allowed[$m] = true;
                }
            }
        }
        if ($matched) {
            if (isset($allowed['GET'])) {
                $allowed['HEAD'] = true;
            }
            $allowed['OPTIONS'] = true;
        }

        $methods = array_keys($allowed);
        sort($methods, SORT_STRING);
        $this->allowCache[$path] = $methods;

        return $methods;
    }

    private function find(string $method, string $path): ?RouteMatch
    {
        foreach ($this->routes->all() as $route) {
            $params = $route->match($method, $path);
            if ($params !== null) {
                return new RouteMatch($route, $params);
            }
        }

        return null;
    }
}
