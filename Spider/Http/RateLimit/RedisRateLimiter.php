<?php

declare(strict_types=1);

namespace Spider\Http\RateLimit;

use Spider\Redis\RedisClientInterface;

/** A shared rate limiter across servers — the Redis counterpart to {@see DatabaseRateLimiter} (roadmap §5's swappable backend requirement). */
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

        // INCR is atomic, so only the one call that takes the count to 1
        // ever sets the window's expiry — no race between "is this a new
        // window" and "start its TTL" the way a read-then-write sequence
        // would risk under concurrent hits.
        $count = $this->redis->incr($redisKey);
        if ($count === 1) {
            $this->redis->expire($redisKey, $windowSeconds);
        }

        $retryAfter = max(0, $this->redis->ttl($redisKey));

        return new Decision($count <= $limit, max(0, $limit - $count), $retryAfter);
    }
}
