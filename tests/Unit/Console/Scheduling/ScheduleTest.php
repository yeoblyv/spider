<?php

declare(strict_types=1);

namespace Tests\Unit\Console\Scheduling;

use PHPUnit\Framework\TestCase;
use Spider\Console\Scheduling\Schedule;

final class ScheduleTest extends TestCase
{
    public function test_command_registers_and_returns_a_fluent_builder(): void
    {
        $schedule = new Schedule();

        $scheduled = $schedule->command('php bin/spider route:cache');
        $scheduled->daily();

        self::assertSame([$scheduled], $schedule->commands());
    }

    public function test_due_returns_only_commands_matching_the_given_time(): void
    {
        $schedule = new Schedule();
        $schedule->command('hourly-job')->hourly();
        $schedule->command('daily-job')->dailyAt('09:00');

        $due = $schedule->due(new \DateTimeImmutable('2026-03-05 09:00:00'));

        self::assertCount(2, $due);
    }

    public function test_due_excludes_commands_not_matching_the_given_time(): void
    {
        $schedule = new Schedule();
        $schedule->command('hourly-job')->hourly();
        $schedule->command('daily-job')->dailyAt('09:00');

        $due = $schedule->due(new \DateTimeImmutable('2026-03-05 09:15:00'));

        self::assertSame([], $due);
    }
}
