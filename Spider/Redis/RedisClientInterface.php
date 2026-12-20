<?php

declare(strict_types=1);

namespace Spider\Redis;

/**
 * The minimal set of Redis commands Spider's own Redis-backed adapters
 * (cache, session, rate limiting, queue) actually use — not a general Redis
 * client contract. Kept small and Spider-owned specifically so it can be
 * faked precisely in tests without depending on a real Redis server or a
 * specific client library's own interface (see {@see PredisClient}, the
 * concrete adapter over predis/predis).
 *
 * @experimental Outside the SemVer promise; may change in a 1.x minor
 *     release. See docs/architecture/stability.md.
 */
interface RedisClientInterface
{
    public function get(string $key): ?string;

    public function set(string $key, string $value): void;

    public function setex(string $key, int $seconds, string $value): void;

    public function del(string ...$keys): int;

    public function exists(string $key): bool;

    /** Atomically increments $key (starting from 0) and returns the new value. */
    public function incr(string $key): int;

    public function expire(string $key, int $seconds): void;

    /** Seconds until $key expires; -1 if it exists with no TTL; -2 if it doesn't exist — matching Redis's own TTL semantics. */
    public function ttl(string $key): int;

    public function rpush(string $key, string $value): void;

    public function lpop(string $key): ?string;

    public function hset(string $key, string $field, string $value): void;

    public function hget(string $key, string $field): ?string;

    public function hdel(string $key, string $field): void;

    public function zadd(string $key, float $score, string $member): void;

    public function zrem(string $key, string $member): void;

    /** @return list<string> Members scored within [$min, $max], ascending. */
    public function zrangebyscore(string $key, float $min, float $max): array;

    /**
     * Every key matching $pattern (Redis glob syntax, e.g. "cache:*"). Not a
     * hot-path operation — backed by KEYS, which blocks the server for the
     * duration of the scan on a large keyspace; used here only for the rare,
     * deliberate case of wiping an entire cache/queue namespace at once.
     *
     * @return list<string>
     */
    public function keys(string $pattern): array;
}
