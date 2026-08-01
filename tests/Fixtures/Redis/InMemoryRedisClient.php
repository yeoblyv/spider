<?php

declare(strict_types=1);

namespace Tests\Fixtures\Redis;

use Psr\Clock\ClockInterface;
use Spider\Redis\RedisClientInterface;

/**
 * A single-process, in-memory stand-in for a real Redis server, mirroring
 * the semantics of the commands {@see RedisClientInterface} exposes closely
 * enough for unit tests — including TTL expiry, which needs a clock instead
 * of wall-clock time to stay deterministic. Per docs/testing.md §4.
 */
final class InMemoryRedisClient implements RedisClientInterface
{
    /** @var array<string, string> */
    private array $strings = [];
    /** @var array<string, int> */
    private array $expiresAt = [];
    /** @var array<string, list<string>> */
    private array $lists = [];
    /** @var array<string, array<string, string>> */
    private array $hashes = [];
    /** @var array<string, array<string, float>> Sorted set: member => score. */
    private array $sortedSets = [];

    public function __construct(private readonly ClockInterface $clock)
    {
    }

    public function get(string $key): ?string
    {
        return $this->isLive($key) ? $this->strings[$key] : null;
    }

    public function set(string $key, string $value): void
    {
        $this->strings[$key] = $value;
        unset($this->expiresAt[$key]);
    }

    public function setex(string $key, int $seconds, string $value): void
    {
        $this->strings[$key] = $value;
        $this->expiresAt[$key] = $this->clock->now()->getTimestamp() + $seconds;
    }

    public function del(string ...$keys): int
    {
        $count = 0;
        foreach ($keys as $key) {
            if ($this->keyExists($key)) {
                unset($this->strings[$key], $this->expiresAt[$key], $this->lists[$key], $this->hashes[$key], $this->sortedSets[$key]);
                $count++;
            }
        }

        return $count;
    }

    public function exists(string $key): bool
    {
        return $this->keyExists($key);
    }

    public function incr(string $key): int
    {
        $current = $this->isLive($key) ? (int)$this->strings[$key] : 0;
        $next = $current + 1;
        $this->strings[$key] = (string)$next;

        return $next;
    }

    public function expire(string $key, int $seconds): void
    {
        if (isset($this->strings[$key])) {
            $this->expiresAt[$key] = $this->clock->now()->getTimestamp() + $seconds;
        }
    }

    public function ttl(string $key): int
    {
        if (!$this->isLive($key)) {
            return -2;
        }
        if (!isset($this->expiresAt[$key])) {
            return -1;
        }

        return max(0, $this->expiresAt[$key] - $this->clock->now()->getTimestamp());
    }

    public function rpush(string $key, string $value): void
    {
        $this->lists[$key][] = $value;
    }

    public function lpop(string $key): ?string
    {
        if (($this->lists[$key] ?? []) === []) {
            return null;
        }

        $value = array_shift($this->lists[$key]);
        if ($this->lists[$key] === []) {
            unset($this->lists[$key]);
        }

        return $value;
    }

    public function hset(string $key, string $field, string $value): void
    {
        $this->hashes[$key][$field] = $value;
    }

    public function hget(string $key, string $field): ?string
    {
        return $this->hashes[$key][$field] ?? null;
    }

    public function hdel(string $key, string $field): void
    {
        unset($this->hashes[$key][$field]);
        if (($this->hashes[$key] ?? null) === []) {
            unset($this->hashes[$key]);
        }
    }

    public function zadd(string $key, float $score, string $member): void
    {
        $this->sortedSets[$key][$member] = $score;
    }

    public function zrem(string $key, string $member): void
    {
        unset($this->sortedSets[$key][$member]);
        if (($this->sortedSets[$key] ?? null) === []) {
            unset($this->sortedSets[$key]);
        }
    }

    public function zrangebyscore(string $key, float $min, float $max): array
    {
        $members = $this->sortedSets[$key] ?? [];
        $matching = array_filter($members, static fn (float $score): bool => $score >= $min && $score <= $max);
        asort($matching);

        return array_keys($matching);
    }

    public function keys(string $pattern): array
    {
        $regex = '/^' . str_replace('\*', '.*', preg_quote($pattern, '/')) . '$/';
        $allKeys = array_unique([...array_keys($this->strings), ...array_keys($this->lists), ...array_keys($this->hashes), ...array_keys($this->sortedSets)]);

        return array_values(array_filter(
            $allKeys,
            fn (string $key): bool => $this->keyExists($key) && preg_match($regex, $key) === 1
        ));
    }

    /** Whether $key exists under any data type — real Redis has one unified keyspace, unlike this fixture's per-type arrays. */
    private function keyExists(string $key): bool
    {
        if (isset($this->lists[$key]) || isset($this->hashes[$key]) || isset($this->sortedSets[$key])) {
            return true;
        }

        return $this->isLive($key);
    }

    private function isLive(string $key): bool
    {
        if (!isset($this->strings[$key])) {
            return false;
        }

        if (isset($this->expiresAt[$key]) && $this->expiresAt[$key] <= $this->clock->now()->getTimestamp()) {
            unset($this->strings[$key], $this->expiresAt[$key]);

            return false;
        }

        return true;
    }
}
