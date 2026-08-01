<?php

declare(strict_types=1);

namespace Tests\Fixtures\Clock;

use Psr\Clock\ClockInterface;

/** A clock a test can advance mid-test, for expiry tests against a single stateful object (e.g. ArrayCache) that can't be reconstructed with a new clock. */
final class MutableClock implements ClockInterface
{
    public function __construct(private \DateTimeImmutable $now)
    {
    }

    public function now(): \DateTimeImmutable
    {
        return $this->now;
    }

    public function set(\DateTimeImmutable $now): void
    {
        $this->now = $now;
    }
}
