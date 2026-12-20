<?php

declare(strict_types=1);

namespace Tests\Unit\Console\Scheduling;

use PHPUnit\Framework\TestCase;
use Spider\Console\Scheduling\ScheduledCommand;

final class ScheduledCommandTest extends TestCase
{
    public function test_the_default_expression_is_every_minute(): void
    {
        $scheduled = new ScheduledCommand('php bin/spider route:cache');

        self::assertSame('* * * * *', $scheduled->expression());
        self::assertSame('php bin/spider route:cache', $scheduled->commandLine());
    }

    public function test_daily_at_sets_the_exact_hour_and_minute(): void
    {
        $scheduled = (new ScheduledCommand('cmd'))->dailyAt('13:30');

        self::assertSame('30 13 * * *', $scheduled->expression());
    }

    public function test_hourly_at_sets_the_minute_with_a_wildcard_hour(): void
    {
        $scheduled = (new ScheduledCommand('cmd'))->hourlyAt(15);

        self::assertSame('15 * * * *', $scheduled->expression());
    }

    /** @dataProvider fluentHelpers */
    public function test_fluent_helpers_produce_the_expected_expression(string $method, string $expected): void
    {
        $scheduled = (new ScheduledCommand('cmd'))->{$method}();

        self::assertSame($expected, $scheduled->expression());
    }

    /** @return list<list<string>> */
    public static function fluentHelpers(): array
    {
        return [
            ['everyMinute', '* * * * *'],
            ['everyFiveMinutes', '*/5 * * * *'],
            ['everyFifteenMinutes', '*/15 * * * *'],
            ['everyThirtyMinutes', '*/30 * * * *'],
            ['hourly', '0 * * * *'],
            ['daily', '0 0 * * *'],
            ['weekly', '0 0 * * 0'],
            ['monthly', '0 0 1 * *'],
        ];
    }

    public function test_is_due_at_reflects_the_configured_expression(): void
    {
        $scheduled = (new ScheduledCommand('cmd'))->dailyAt('09:00');

        self::assertTrue($scheduled->isDueAt(new \DateTimeImmutable('2026-03-05 09:00:00')));
        self::assertFalse($scheduled->isDueAt(new \DateTimeImmutable('2026-03-05 09:01:00')));
    }

    public function test_an_invalid_expression_is_rejected_where_the_schedule_is_defined(): void
    {
        $command = new ScheduledCommand('report:send');

        try {
            $command->cron('0 0 * * Monday');
            self::fail('An invalid expression must be rejected by cron().');
        } catch (\InvalidArgumentException $e) {
            self::assertStringContainsString('day-of-week', $e->getMessage());
        }

        self::assertSame('* * * * *', $command->expression());
    }
}
