<?php

declare(strict_types=1);

namespace Spider\Security\Auth\Throttle;

use Spider\Redis\RedisClientInterface;

/** A shared login-throttle store across servers — the Redis counterpart to {@see DatabaseThrottleStore} (roadmap §5's swappable backend requirement). */
final class RedisThrottleStore implements ThrottleStoreInterface
{
    public function __construct(
        private readonly RedisClientInterface $redis,
        private readonly string $prefix = 'throttle:',
    ) {
    }

    public function get(string $key): ?ThrottleState
    {
        $redisKey = $this->prefixed($key);
        $attempts = $this->redis->hget($redisKey, 'attempts');
        $lastAttemptAt = $this->redis->hget($redisKey, 'last_attempt_at');

        if ($attempts === null || $lastAttemptAt === null) {
            return null;
        }

        return new ThrottleState((int)$attempts, new \DateTimeImmutable('@' . $lastAttemptAt));
    }

    public function increment(string $key, \DateTimeImmutable $when): ThrottleState
    {
        $redisKey = $this->prefixed($key);
        $current = $this->get($key);
        $attempts = ($current === null ? 0 : $current->attempts) + 1;

        $this->redis->hset($redisKey, 'attempts', (string)$attempts);
        $this->redis->hset($redisKey, 'last_attempt_at', (string)$when->getTimestamp());

        return new ThrottleState($attempts, $when);
    }

    public function clear(string $key): void
    {
        $this->redis->del($this->prefixed($key));
    }

    private function prefixed(string $key): string
    {
        return $this->prefix . $key;
    }
}
