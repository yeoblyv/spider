<?php

declare(strict_types=1);

namespace Spider\Http\Session;

use Spider\Redis\RedisClientInterface;

/**
 * A shared, Redis-backed session store for PHP's native session mechanism,
 * registered via {@see NativeSession}'s constructor — replaces the default
 * per-server file handler so sessions survive load-balanced requests across
 * multiple web servers (roadmap §5's swappable session backend).
 *
 * @experimental Outside the SemVer promise; may change in a 1.x minor
 *     release. See docs/architecture/stability.md.
 */
final class RedisSessionHandler implements \SessionHandlerInterface, \SessionUpdateTimestampHandlerInterface
{
    public function __construct(
        private readonly RedisClientInterface $redis,
        private readonly int $ttlSeconds = 1440,
        private readonly string $prefix = 'session:',
    ) {
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string
    {
        return $this->redis->get($this->prefixed($id)) ?? '';
    }

    public function write(string $id, string $data): bool
    {
        $this->redis->setex($this->prefixed($id), $this->ttlSeconds, $data);

        return true;
    }

    public function destroy(string $id): bool
    {
        $this->redis->del($this->prefixed($id));

        return true;
    }

    /** Nothing to sweep: setex() already lets Redis expire each session key on its own schedule, unlike PHP's default file handler. */
    public function gc(int $max_lifetime): int
    {
        return 0;
    }

    /** Strict session mode asks this before using an id: only ids with stored data are accepted. */
    public function validateId(string $id): bool
    {
        return $this->redis->exists($this->prefixed($id));
    }

    /** Called instead of write() when the data did not change: keeps the session alive. */
    public function updateTimestamp(string $id, string $data): bool
    {
        $this->redis->expire($this->prefixed($id), $this->ttlSeconds);

        return true;
    }

    private function prefixed(string $id): string
    {
        return $this->prefix . $id;
    }
}
