<?php

declare(strict_types=1);

namespace Spider\Clock;

use Psr\Clock\ClockInterface;

/** PSR-20 clock backed by the system time. */
final class SystemClock implements ClockInterface
{
    public function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('now');
    }
}
