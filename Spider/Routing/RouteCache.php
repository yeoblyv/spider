<?php

declare(strict_types=1);

namespace Spider\Routing;

use Psr\SimpleCache\CacheInterface;
use Spider\Http\HttpMethod;

/**
 * Caches the compiled route table so production doesn't rebuild it (and
 * recompile every path pattern) on every request (roadmap §1). Transparent
 * by convention, not automatic — an application checks {@see has()} at boot
 * and falls back to building routes normally when no cache is warm, managed
 * via the `route:cache`/`route:clear` console commands.
 *
 * A CALLBACK route (a route registered with a closure, e.g. `Route::callback()`)
 * cannot be cached: a closure is code, not data, and has no general,
 * reliable serialization. store() rejects a RouteCollection containing one —
 * convert it to a controller action to make it cacheable.
 */
final class RouteCache
{
    private const CACHE_KEY = 'spider.routes.compiled';

    public function __construct(private readonly CacheInterface $cache)
    {
    }

    public function has(): bool
    {
        return $this->cache->has(self::CACHE_KEY);
    }

    /** @throws \RuntimeException When $routes contains a CALLBACK route. */
    public function store(RouteCollection $routes): void
    {
        $specs = [];
        foreach ($routes->all() as $route) {
            if ($route->getHandlerType() === HandlerType::CALLBACK) {
                throw new \RuntimeException(
                    "Cannot cache route \"{$route->getPath()}\": CALLBACK routes (closures) are not serializable. Use a controller action instead."
                );
            }

            $specs[] = [
                'methods' => $this->methodsBitmask($route->getHttpMethods()),
                'path' => $route->getPath(),
                'handlerType' => $route->getHandlerType(),
                'target' => $route->getTarget(),
                'status' => $route->getStatus(),
            ];
        }

        $this->cache->set(self::CACHE_KEY, $specs);
    }

    /** Per-route middleware is not preserved — see the class docblock. */
    public function load(): RouteCollection
    {
        /** @var list<array{methods:int,path:string,handlerType:int,target:string,status:int}> $specs */
        $specs = $this->cache->get(self::CACHE_KEY, []);

        $routes = new RouteCollection();
        foreach ($specs as $spec) {
            $routes->add(new Route($spec['methods'], $spec['path'], $spec['handlerType'], $spec['target'], $spec['status']));
        }

        return $routes;
    }

    public function clear(): void
    {
        $this->cache->delete(self::CACHE_KEY);
    }

    /** @param string[] $methods */
    private function methodsBitmask(array $methods): int
    {
        $map = [
            'GET' => HttpMethod::GET,
            'POST' => HttpMethod::POST,
            'PUT' => HttpMethod::PUT,
            'DELETE' => HttpMethod::DELETE,
            'PATCH' => HttpMethod::PATCH,
        ];

        $bitmask = 0;
        foreach ($methods as $method) {
            $bitmask |= $map[$method] ?? 0;
        }

        return $bitmask;
    }
}
