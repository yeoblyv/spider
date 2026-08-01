<?php

declare(strict_types=1);

namespace Spider\Http\RateLimit;

/** Per-identity/per-route rate limiting (docs/security-and-api-spec.md §I.8, §I.10). */
interface RateLimiterInterface
{
    /** Records one hit against $key and reports whether it is still within $limit for the current $windowSeconds window. */
    public function hit(string $key, int $limit, int $windowSeconds): Decision;
}
