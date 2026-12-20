<?php

declare(strict_types=1);

namespace Spider\Security\Auth\Throttle;

use Spider\Redis\RedisClientInterface;

/**
 * A shared login-throttle store across servers, the Redis counterpart to
 * {@see DatabaseThrottleStore} (roadmap section 5's swappable backend requirement).
 *
 * Attempts are counted with INCR on '<prefix><key>:attempts', so parallel
 * failures are all counted. The last attempt time is stored separately in
 * '<prefix><key>:last' and is last-writer-wins. State written by earlier
 * versions in a single hash is ignored and removed by clear().
 *
 * @experimental Outside the SemVer promise; may change in a 1.x minor
 *     release. See docs/architecture/stability.md.
 */
final class RedisThrottleStore implements ThrottleStoreInterface
{
    public function __construct(
        private readonly RedisClientInterface $redis,
        private readonly string $prefix = 'throttle:',
    ) {
    }

    public function get(string $key): ?ThrottleState
    {
        $attempts = $this->redis->get($this->attemptsKey($key));
        $lastAttemptAt = $this->redis->get($this->lastKey($key));

        if ($attempts === null || $lastAttemptAt === null) {
            return null;
        }

        return new ThrottleState((int)$attempts, new \DateTimeImmutable('@' . $lastAttemptAt));
    }

    public function increment(string $key, \DateTimeImmutable $when): ThrottleState
    {
        $attempts = $this->redis->incr($this->attemptsKey($key));
        $this->redis->set($this->lastKey($key), (string)$when->getTimestamp());

        return new ThrottleState($attempts, $when);
    }

    public function clear(string $key): void
    {
        $this->redis->del($this->attemptsKey($key), $this->lastKey($key), $this->prefix . $key);
    }

    /**
     * Returns 0 without touching Redis: the store keeps no index of its keys
     * to scan. Its keys have no expiry either, so state stays until clear()
     * removes it.
     */
    public function prune(\DateTimeImmutable $before): int
    {
        return 0;
    }

    private function attemptsKey(string $key): string
    {
        return $this->prefix . $key . ':attempts';
    }

    private function lastKey(string $key): string
    {
        return $this->prefix . $key . ':last';
    }
}
