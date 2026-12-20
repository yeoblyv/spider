<?php

declare(strict_types=1);

namespace Spider\Http\RateLimit;

use Spider\Redis\RedisClientInterface;

/**
 * A shared rate limiter across servers — the Redis counterpart to {@see DatabaseRateLimiter} (roadmap §5's swappable backend requirement).
 *
 * @experimental Outside the SemVer promise; may change in a 1.x minor
 *     release. See docs/architecture/stability.md.
 */
final class RedisRateLimiter implements RateLimiterInterface
{
    public function __construct(
        private readonly RedisClientInterface $redis,
        private readonly string $prefix = 'ratelimit:',
    ) {
    }

    public function hit(string $key, int $limit, int $windowSeconds): Decision
    {
        $redisKey = $this->prefix . $key;

        // INCR is atomic, so parallel hits are all counted. The expiry is set
        // in a separate call; if an earlier call stopped between the two, the
        // counter has no expiry (TTL -1) and would block the key forever, so
        // any hit that finds no expiry sets it again.
        $count = $this->redis->incr($redisKey);
        $ttl = $this->redis->ttl($redisKey);
        if ($count === 1 || $ttl < 0) {
            $this->redis->expire($redisKey, $windowSeconds);
            $ttl = $windowSeconds;
        }

        $retryAfter = max(0, $ttl);

        return new Decision($count <= $limit, max(0, $limit - $count), $retryAfter);
    }

    /** Returns 0 without touching Redis: every counter expires with its window. */
    public function prune(\DateTimeImmutable $before): int
    {
        return 0;
    }
}
