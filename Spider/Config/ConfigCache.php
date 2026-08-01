<?php

declare(strict_types=1);

namespace Spider\Config;

use Psr\SimpleCache\CacheInterface;

/**
 * Caches merged configuration data so production doesn't re-parse and
 * re-merge config files on every request (roadmap §1). Transparent by
 * convention, not automatic: an application checks {@see has()} at boot and
 * falls back to building a fresh FileConfig when no cache is warm — nothing
 * here re-parses files itself. Staleness is the developer's responsibility,
 * managed via the `config:cache`/`config:clear` console commands.
 */
final class ConfigCache
{
    private const CACHE_KEY = 'spider.config.compiled';

    public function __construct(private readonly CacheInterface $cache)
    {
    }

    public function has(): bool
    {
        return $this->cache->has(self::CACHE_KEY);
    }

    /** @param array<string, mixed> $settings */
    public function store(array $settings): void
    {
        $this->cache->set(self::CACHE_KEY, $settings);
    }

    public function load(): ArrayConfig
    {
        /** @var array<string, mixed> $data */
        $data = $this->cache->get(self::CACHE_KEY, []);

        return new ArrayConfig($data);
    }

    public function clear(): void
    {
        $this->cache->delete(self::CACHE_KEY);
    }
}
