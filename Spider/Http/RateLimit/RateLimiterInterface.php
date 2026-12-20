<?php

declare(strict_types=1);

namespace Spider\Http\RateLimit;

/** Per-identity/per-route rate limiting (docs/security-and-api-spec.md §I.8, §I.10). */
interface RateLimiterInterface
{
    /** Records one hit against $key and reports whether it is still within $limit for the current $windowSeconds window. */
    public function hit(string $key, int $limit, int $windowSeconds): Decision;

    /**
     * Deletes the counters of every window that ended before $before. The
     * keys can hold client addresses, so prune them on a schedule.
     *
     * @return int The number of counters deleted; 0 for a store whose counters expire on their own.
     *
     * @since 1.0.0
     */
    public function prune(\DateTimeImmutable $before): int;
}
