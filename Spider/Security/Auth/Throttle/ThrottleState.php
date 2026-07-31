<?php

declare(strict_types=1);

namespace Spider\Security\Auth\Throttle;

/** Failure count and the timestamp of the most recent one, for a single throttle key. */
final readonly class ThrottleState
{
    public function __construct(
        public int $attempts,
        public \DateTimeImmutable $lastAttemptAt,
    ) {
    }
}
