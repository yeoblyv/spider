<?php

declare(strict_types=1);

namespace Tests\Fixtures\Http\RateLimit;

use Spider\Http\RateLimit\Decision;
use Spider\Http\RateLimit\RateLimiterInterface;

/** In-memory RateLimiterInterface for tests, per docs/testing.md §4. */
final class InMemoryRateLimiter implements RateLimiterInterface
{
    /** @var array<string, int> */
    private array $hits = [];

    public function hit(string $key, int $limit, int $windowSeconds): Decision
    {
        $count = ($this->hits[$key] ?? 0) + 1;
        $this->hits[$key] = $count;

        return new Decision($count <= $limit, max(0, $limit - $count), $windowSeconds);
    }

    /** Keeps no windows, so there is nothing to prune. */
    public function prune(\DateTimeImmutable $before): int
    {
        return 0;
    }
}
