<?php

declare(strict_types=1);

namespace Spider\Queue;

/** How many times a failing job is retried, and how long to wait before each further attempt (roadmap §3's retry-with-backoff requirement). */
final readonly class RetryPolicy
{
    public function __construct(
        public int $maxAttempts = 3,
        public int $baseDelaySeconds = 10,
    ) {
    }

    public function hasAttemptsLeft(int $attempts): bool
    {
        return $attempts < $this->maxAttempts;
    }

    /** Exponential backoff: attempt 1 waits baseDelaySeconds, attempt 2 waits double that, and so on. */
    public function nextAttemptDelaySeconds(int $attempts): int
    {
        return $this->baseDelaySeconds * (2 ** max(0, $attempts - 1));
    }
}
