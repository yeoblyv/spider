<?php

declare(strict_types=1);

namespace Tests\Fixtures\Redis;

use Spider\Redis\RedisClientInterface;

/**
 * Decorates a Redis client and runs a callback once, right before the first
 * mutating call. The callback stands in for another process writing between
 * two of our calls; it must use the inner client, or the decorator recurses.
 */
final class RacingRedisClient implements RedisClientInterface
{
    private bool $fired = false;

    /** @var \Closure(): mixed */
    private \Closure $race;

    /** @param callable(): mixed $race Writes of the simulated other process; its result is ignored. */
    public function __construct(private readonly RedisClientInterface $inner, callable $race)
    {
        $this->race = \Closure::fromCallable($race);
    }

    public function fired(): bool
    {
        return $this->fired;
    }

    public function get(string $key): ?string
    {
        return $this->inner->get($key);
    }

    public function set(string $key, string $value): void
    {
        $this->beforeWrite();
        $this->inner->set($key, $value);
    }

    public function setex(string $key, int $seconds, string $value): void
    {
        $this->beforeWrite();
        $this->inner->setex($key, $seconds, $value);
    }

    public function del(string ...$keys): int
    {
        $this->beforeWrite();

        return $this->inner->del(...$keys);
    }

    public function exists(string $key): bool
    {
        return $this->inner->exists($key);
    }

    public function incr(string $key): int
    {
        $this->beforeWrite();

        return $this->inner->incr($key);
    }

    public function expire(string $key, int $seconds): void
    {
        $this->beforeWrite();
        $this->inner->expire($key, $seconds);
    }

    public function ttl(string $key): int
    {
        return $this->inner->ttl($key);
    }

    public function rpush(string $key, string $value): void
    {
        $this->beforeWrite();
        $this->inner->rpush($key, $value);
    }

    public function lpop(string $key): ?string
    {
        $this->beforeWrite();

        return $this->inner->lpop($key);
    }

    public function hset(string $key, string $field, string $value): void
    {
        $this->beforeWrite();
        $this->inner->hset($key, $field, $value);
    }

    public function hget(string $key, string $field): ?string
    {
        return $this->inner->hget($key, $field);
    }

    public function hdel(string $key, string $field): void
    {
        $this->beforeWrite();
        $this->inner->hdel($key, $field);
    }

    public function zadd(string $key, float $score, string $member): void
    {
        $this->beforeWrite();
        $this->inner->zadd($key, $score, $member);
    }

    public function zrem(string $key, string $member): void
    {
        $this->beforeWrite();
        $this->inner->zrem($key, $member);
    }

    public function zrangebyscore(string $key, float $min, float $max): array
    {
        return $this->inner->zrangebyscore($key, $min, $max);
    }

    public function keys(string $pattern): array
    {
        return $this->inner->keys($pattern);
    }

    private function beforeWrite(): void
    {
        if (!$this->fired) {
            $this->fired = true;
            ($this->race)();
        }
    }
}
