<?php

declare(strict_types=1);

namespace Tests\Contract;

use PHPUnit\Framework\TestCase;
use Psr\Clock\ClockInterface;
use Spider\Clock\SystemClock;

final class ClockTest extends TestCase
{
    public function test_system_clock_implements_the_psr20_interface(): void
    {
        self::assertInstanceOf(ClockInterface::class, new SystemClock());
    }
}
