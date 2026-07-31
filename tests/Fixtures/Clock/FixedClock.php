<?php

declare(strict_types=1);

namespace Tests\Fixtures\Clock;

use Psr\Clock\ClockInterface;

/** Deterministic clock for tests, per docs/testing.md §4. */
final class FixedClock implements ClockInterface
{
    private \DateTimeImmutable $now;

    public function __construct(?\DateTimeImmutable $now = null)
    {
        $this->now = $now ?? new \DateTimeImmutable('2026-01-15T12:00:00+00:00');
    }

    public function now(): \DateTimeImmutable
    {
        return $this->now;
    }
}
