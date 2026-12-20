<?php

declare(strict_types=1);

namespace Spider\Cache;

use Spider\Redis\RedisClientInterface;

/**
 * A PSR-16 backend shared across servers — the missing piece ArrayCache (per-process) and FileCache (per-server) can't be for a multi-server deployment (roadmap §5).
 *
 * @experimental Outside the SemVer promise; may change in a 1.x minor
 *     release. See docs/architecture/stability.md.
 */
final class RedisCache extends AbstractCache
{
    public function __construct(
        private readonly RedisClientInterface $redis,
        private readonly string $prefix = 'cache:',
    ) {
    }

    public function clear(): bool
    {
        $keys = $this->redis->keys($this->prefix . '*');
        if ($keys === []) {
            return true;
        }

        return $this->redis->del(...$keys) === count($keys);
    }

    protected function doGet(string $key, mixed $default): mixed
    {
        $raw = $this->redis->get($this->prefixed($key));
        if ($raw === null) {
            return $default;
        }

        $value = @unserialize($raw);

        return $value === false && $raw !== serialize(false) ? $default : $value;
    }

    protected function doSet(string $key, mixed $value, ?int $ttlSeconds): bool
    {
        $raw = serialize($value);
        $prefixed = $this->prefixed($key);

        if ($ttlSeconds !== null) {
            $this->redis->setex($prefixed, $ttlSeconds, $raw);
        } else {
            $this->redis->set($prefixed, $raw);
        }

        return true;
    }

    protected function doDelete(string $key): bool
    {
        $this->redis->del($this->prefixed($key));

        return true;
    }

    protected function doHas(string $key): bool
    {
        return $this->redis->exists($this->prefixed($key));
    }

    private function prefixed(string $key): string
    {
        return $this->prefix . $key;
    }
}
