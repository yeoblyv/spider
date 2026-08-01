<?php

declare(strict_types=1);

namespace Spider\Container;

use Psr\SimpleCache\CacheInterface;

/**
 * Persists the recipe map {@see Container::warmRecipesFor()} computes, so a
 * later request's Container can be constructed with it and skip reflection
 * entirely for every class it covers (roadmap §1's "compiled container").
 * Transparent by convention, not automatic — an application checks
 * {@see has()} at boot and constructs a plain `new Container()` when no
 * cache is warm. Managed via the `container:cache`/`container:clear`
 * console commands.
 */
final class AutowiringCache
{
    private const CACHE_KEY = 'spider.container.autowiring';

    public function __construct(private readonly CacheInterface $cache)
    {
    }

    public function has(): bool
    {
        return $this->cache->has(self::CACHE_KEY);
    }

    /** @param array<class-string, list<array{name: string, typeName: ?class-string, nullable: bool, hasDefault: bool, default: mixed}>> $recipes */
    public function store(array $recipes): void
    {
        $this->cache->set(self::CACHE_KEY, $recipes);
    }

    /** @return array<class-string, list<array{name: string, typeName: ?class-string, nullable: bool, hasDefault: bool, default: mixed}>> */
    public function load(): array
    {
        /** @var array<class-string, list<array{name: string, typeName: ?class-string, nullable: bool, hasDefault: bool, default: mixed}>> $recipes */
        $recipes = $this->cache->get(self::CACHE_KEY, []);

        return $recipes;
    }

    public function clear(): void
    {
        $this->cache->delete(self::CACHE_KEY);
    }
}
