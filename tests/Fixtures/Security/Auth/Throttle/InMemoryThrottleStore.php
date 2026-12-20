<?php

declare(strict_types=1);

namespace Tests\Fixtures\Security\Auth\Throttle;

use Spider\Security\Auth\Throttle\ThrottleState;
use Spider\Security\Auth\Throttle\ThrottleStoreInterface;

/** In-memory ThrottleStoreInterface for unit-testing Throttler's backoff math in isolation, per docs/testing.md §4. */
final class InMemoryThrottleStore implements ThrottleStoreInterface
{
    /** @var array<string, ThrottleState> */
    private array $states = [];

    public function get(string $key): ?ThrottleState
    {
        return $this->states[$key] ?? null;
    }

    public function increment(string $key, \DateTimeImmutable $when): ThrottleState
    {
        $attempts = (isset($this->states[$key]) ? $this->states[$key]->attempts : 0) + 1;
        return $this->states[$key] = new ThrottleState($attempts, $when);
    }

    public function clear(string $key): void
    {
        unset($this->states[$key]);
    }

    public function prune(\DateTimeImmutable $before): int
    {
        $count = count($this->states);
        $this->states = array_filter($this->states, static fn (ThrottleState $state): bool => $state->lastAttemptAt >= $before);

        return $count - count($this->states);
    }

    /** @return list<string> Every key with stored state. */
    public function keys(): array
    {
        return array_keys($this->states);
    }
}
