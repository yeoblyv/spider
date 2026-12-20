<?php

declare(strict_types=1);

namespace Spider\Redis;

use Predis\ClientInterface;

/**
 * Adapts predis/predis (a pure-PHP client — no ext-redis required) to
 * {@see RedisClientInterface}. Predis dispatches Redis commands via `__call()`
 * rather than declaring them on its own interface, so this class exists as
 * the one place that indirection is resolved into explicit, typed methods
 * the rest of Spider depends on instead of Predis directly.
 *
 * @experimental Outside the SemVer promise; may change in a 1.x minor
 *     release. See docs/architecture/stability.md.
 */
final class PredisClient implements RedisClientInterface
{
    public function __construct(private readonly ClientInterface $client)
    {
    }

    public function get(string $key): ?string
    {
        $value = $this->client->get($key);

        return $value === null ? null : (string)$value;
    }

    public function set(string $key, string $value): void
    {
        $this->client->set($key, $value);
    }

    public function setex(string $key, int $seconds, string $value): void
    {
        $this->client->setex($key, $seconds, $value);
    }

    public function del(string ...$keys): int
    {
        if ($keys === []) {
            return 0;
        }

        return (int)$this->client->del($keys);
    }

    public function exists(string $key): bool
    {
        return (int)$this->client->exists($key) > 0;
    }

    public function incr(string $key): int
    {
        return (int)$this->client->incr($key);
    }

    public function expire(string $key, int $seconds): void
    {
        $this->client->expire($key, $seconds);
    }

    public function ttl(string $key): int
    {
        return (int)$this->client->ttl($key);
    }

    public function rpush(string $key, string $value): void
    {
        $this->client->rpush($key, [$value]);
    }

    public function lpop(string $key): ?string
    {
        $value = $this->client->lpop($key);

        return $value === null ? null : (string)$value;
    }

    public function hset(string $key, string $field, string $value): void
    {
        $this->client->hset($key, $field, $value);
    }

    public function hget(string $key, string $field): ?string
    {
        $value = $this->client->hget($key, $field);

        return $value === null ? null : (string)$value;
    }

    public function hdel(string $key, string $field): void
    {
        $this->client->hdel($key, [$field]);
    }

    public function zadd(string $key, float $score, string $member): void
    {
        $this->client->zadd($key, [$member => $score]);
    }

    public function zrem(string $key, string $member): void
    {
        $this->client->zrem($key, $member);
    }

    public function zrangebyscore(string $key, float $min, float $max): array
    {
        /** @var list<string> $members */
        $members = $this->client->zrangebyscore($key, (string)$min, (string)$max);

        return $members;
    }

    public function keys(string $pattern): array
    {
        /** @var list<string> $keys */
        $keys = $this->client->keys($pattern);

        return $keys;
    }
}
