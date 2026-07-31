<?php

declare(strict_types=1);

namespace Tests\Unit\Clock;

use PHPUnit\Framework\TestCase;
use Spider\Clock\SystemClock;

final class SystemClockTest extends TestCase
{
    public function test_now_returns_the_current_time(): void
    {
        $before = time();
        $now = (new SystemClock())->now();
        $after = time();

        self::assertGreaterThanOrEqual($before, $now->getTimestamp());
        self::assertLessThanOrEqual($after, $now->getTimestamp());
    }

    public function test_now_returns_a_new_instance_each_call(): void
    {
        $clock = new SystemClock();

        self::assertNotSame($clock->now(), $clock->now());
    }
}
