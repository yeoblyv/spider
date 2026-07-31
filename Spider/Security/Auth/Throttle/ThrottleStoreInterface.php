<?php

declare(strict_types=1);

namespace Spider\Security\Auth\Throttle;

/**
 * Persists failure counts for {@see Throttler}. Spider's default,
 * DatabaseThrottleStore, is deliberately database-backed rather than an
 * in-process counter: PHP-FPM is a shared-nothing execution model
 * (ADR-0001), so per-worker memory does not persist between requests and
 * cannot throttle anything on its own.
 */
interface ThrottleStoreInterface
{
    public function get(string $key): ?ThrottleState;

    /** Records one more failure for $key "now", returning the updated state. */
    public function increment(string $key, \DateTimeImmutable $when): ThrottleState;

    public function clear(string $key): void;
}
