<?php

declare(strict_types=1);

namespace Spider\Routing;

use Psr\Container\ContainerInterface;
use Psr\SimpleCache\CacheInterface;
use Spider\Http\HttpMethod;

/**
 * Stores route definitions and ordered middleware service identifiers.
 *
 * Pass the application's container to restore middleware references. Callback
 * routes and directly attached middleware instances cannot be cached.
 */
final class RouteCache
{
    private const LEGACY_CACHE_KEY = 'spider.routes.compiled';
    private const V2_CACHE_KEY = 'spider.routes.compiled.v2';
    private const CACHE_KEY = 'spider.routes.compiled.v3';
    private const HANDLER_TYPES = [HandlerType::File, HandlerType::Redirect, HandlerType::Controller];
    private const INVALID_CACHE = 'Invalid route cache. Run route:clear and rebuild it.';

    /** Use the application container to restore cached middleware references. */
    public function __construct(
        private readonly CacheInterface $cache,
        private readonly ?ContainerInterface $container = null,
    ) {
    }

    /** Check whether a snapshot exists in the current format. */
    public function has(): bool
    {
        return $this->cache->has(self::CACHE_KEY);
    }

    /**
     * Compile all route definitions before writing the snapshot.
     *
     * @throws \RuntimeException When a route cannot be cached or the write fails.
     */
    public function store(RouteCollection $routes): void
    {
        $specs = [];
        foreach ($routes->all() as $route) {
            if (!in_array($route->getHandlerType(), self::HANDLER_TYPES, true)) {
                throw new \RuntimeException(
                    "Cannot cache route \"{$route->getPath()}\". Use a controller action, file or redirect."
                );
            }

            $middlewareIds = [];
            foreach ($route->getMiddleware() as $middleware) {
                if (!$middleware instanceof MiddlewareReference) {
                    throw new \RuntimeException(
                        "Cannot cache middleware on route \"{$route->getPath()}\". Use a MiddlewareReference for a configured container service."
                    );
                }
                $middlewareIds[] = $middleware->getServiceId();
            }

            $specs[] = [
                'methods' => array_map(static fn (HttpMethod $method): string => $method->value, $route->getMethods()),
                'path' => $route->getPath(),
                'handlerType' => $route->getHandlerType()->value,
                'target' => $route->getTarget(),
                'status' => $route->getStatus(),
                'middleware' => $middlewareIds,
            ];
        }

        if (!$this->cache->set(self::CACHE_KEY, $specs)) {
            throw new \RuntimeException('Could not write the route cache.');
        }
    }

    /**
     * Restore the snapshot, including the middleware order of the live routes.
     *
     * @throws \RuntimeException When the cache is invalid or a middleware container is missing.
     */
    public function load(): RouteCollection
    {
        $specs = $this->cache->get(self::CACHE_KEY, []);
        if (!is_array($specs) || !array_is_list($specs)) {
            throw new \RuntimeException(self::INVALID_CACHE);
        }

        $routes = new RouteCollection();
        foreach ($specs as $spec) {
            $routes->add($this->restoreRoute($spec));
        }

        return $routes;
    }

    /** Delete current and older cache formats. */
    public function clear(): void
    {
        $this->cache->deleteMultiple([self::CACHE_KEY, self::V2_CACHE_KEY, self::LEGACY_CACHE_KEY]);
    }

    private function restoreRoute(mixed $spec): Route
    {
        if (!is_array($spec)
            || !is_array($spec['methods'] ?? null)
            || !array_is_list($spec['methods'])
            || $spec['methods'] === []
            || !is_string($spec['path'] ?? null)
            || !is_string($spec['handlerType'] ?? null)
            || !is_string($spec['target'] ?? null)
            || !is_int($spec['status'] ?? null)
            || !is_array($spec['middleware'] ?? null)
            || !array_is_list($spec['middleware'])
        ) {
            throw new \RuntimeException(self::INVALID_CACHE);
        }

        $methods = [];
        foreach ($spec['methods'] as $name) {
            $method = is_string($name) ? HttpMethod::tryFrom($name) : null;
            if ($method === null) {
                throw new \RuntimeException(self::INVALID_CACHE);
            }
            $methods[] = $method;
        }
        $handlerType = HandlerType::tryFrom($spec['handlerType']);
        if ($handlerType === null || !in_array($handlerType, self::HANDLER_TYPES, true)) {
            throw new \RuntimeException(self::INVALID_CACHE);
        }

        try {
            $route = new Route($methods, $spec['path'], $handlerType, $spec['target'], $spec['status']);
        } catch (\InvalidArgumentException $e) {
            // A snapshot from an older release may hold a pattern that is now rejected.
            throw new \RuntimeException(self::INVALID_CACHE, 0, $e);
        }
        foreach ($spec['middleware'] as $serviceId) {
            if (!is_string($serviceId) || $serviceId === '') {
                throw new \RuntimeException(self::INVALID_CACHE);
            }
            if ($this->container === null) {
                throw new \RuntimeException('Loading cached middleware requires the application container.');
            }

            $route = $route->withMiddleware(new MiddlewareReference($this->container, $serviceId));
        }

        return $route;
    }

}
