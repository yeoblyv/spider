<?php

declare(strict_types=1);

namespace Spider\Http\RateLimit;

/** The outcome of one {@see RateLimiterInterface::hit()} call. */
final readonly class Decision
{
    public function __construct(
        public bool $allowed,
        public int $remaining,
        public int $retryAfterSeconds,
    ) {
    }
}
