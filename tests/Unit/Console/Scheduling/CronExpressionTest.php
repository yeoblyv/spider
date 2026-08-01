<?php

declare(strict_types=1);

namespace Tests\Unit\Console\Scheduling;

use PHPUnit\Framework\TestCase;
use Spider\Console\Scheduling\CronExpression;

final class CronExpressionTest extends TestCase
{
    public function test_every_minute_matches_any_time(): void
    {
        $cron = CronExpression::parse('* * * * *');

        self::assertTrue($cron->matches(new \DateTimeImmutable('2026-03-05 13:47:00')));
        self::assertTrue($cron->matches(new \DateTimeImmutable('2026-01-01 00:00:00')));
    }

    public function test_an_exact_minute_and_hour_matches_only_that_time(): void
    {
        $cron = CronExpression::parse('30 9 * * *');

        self::assertTrue($cron->matches(new \DateTimeImmutable('2026-03-05 09:30:00')));
        self::assertFalse($cron->matches(new \DateTimeImmutable('2026-03-05 09:31:00')));
        self::assertFalse($cron->matches(new \DateTimeImmutable('2026-03-05 10:30:00')));
    }

    public function test_a_step_value_matches_every_nth_unit(): void
    {
        $cron = CronExpression::parse('*/15 * * * *');

        self::assertTrue($cron->matches(new \DateTimeImmutable('2026-03-05 09:00:00')));
        self::assertTrue($cron->matches(new \DateTimeImmutable('2026-03-05 09:15:00')));
        self::assertTrue($cron->matches(new \DateTimeImmutable('2026-03-05 09:30:00')));
        self::assertTrue($cron->matches(new \DateTimeImmutable('2026-03-05 09:45:00')));
        self::assertFalse($cron->matches(new \DateTimeImmutable('2026-03-05 09:10:00')));
    }

    public function test_a_list_matches_any_listed_value(): void
    {
        $cron = CronExpression::parse('0 9,12,17 * * *');

        self::assertTrue($cron->matches(new \DateTimeImmutable('2026-03-05 09:00:00')));
        self::assertTrue($cron->matches(new \DateTimeImmutable('2026-03-05 12:00:00')));
        self::assertTrue($cron->matches(new \DateTimeImmutable('2026-03-05 17:00:00')));
        self::assertFalse($cron->matches(new \DateTimeImmutable('2026-03-05 13:00:00')));
    }

    public function test_a_range_matches_any_value_within_it(): void
    {
        $cron = CronExpression::parse('0 9-17 * * *');

        self::assertTrue($cron->matches(new \DateTimeImmutable('2026-03-05 09:00:00')));
        self::assertTrue($cron->matches(new \DateTimeImmutable('2026-03-05 13:00:00')));
        self::assertTrue($cron->matches(new \DateTimeImmutable('2026-03-05 17:00:00')));
        self::assertFalse($cron->matches(new \DateTimeImmutable('2026-03-05 18:00:00')));
        self::assertFalse($cron->matches(new \DateTimeImmutable('2026-03-05 08:00:00')));
    }

    public function test_a_stepped_range_matches_every_nth_value_within_the_range(): void
    {
        $cron = CronExpression::parse('0 8-18/2 * * *');

        self::assertTrue($cron->matches(new \DateTimeImmutable('2026-03-05 08:00:00')));
        self::assertTrue($cron->matches(new \DateTimeImmutable('2026-03-05 10:00:00')));
        self::assertFalse($cron->matches(new \DateTimeImmutable('2026-03-05 09:00:00')));
        self::assertFalse($cron->matches(new \DateTimeImmutable('2026-03-05 19:00:00')));
    }

    public function test_day_of_week_matches_sunday_as_zero(): void
    {
        // 2026-03-08 is a Sunday.
        $cron = CronExpression::parse('0 0 * * 0');

        self::assertTrue($cron->matches(new \DateTimeImmutable('2026-03-08 00:00:00')));
        self::assertFalse($cron->matches(new \DateTimeImmutable('2026-03-09 00:00:00')));
    }

    public function test_month_and_day_of_month_are_both_enforced(): void
    {
        $cron = CronExpression::parse('0 0 1 1 *');

        self::assertTrue($cron->matches(new \DateTimeImmutable('2026-01-01 00:00:00')));
        self::assertFalse($cron->matches(new \DateTimeImmutable('2026-02-01 00:00:00')));
        self::assertFalse($cron->matches(new \DateTimeImmutable('2026-01-02 00:00:00')));
    }

    public function test_a_wrong_number_of_fields_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        CronExpression::parse('* * * *');
    }

    public function test_an_out_of_range_value_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        CronExpression::parse('60 * * * *');
    }

    public function test_an_inverted_range_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        CronExpression::parse('0 17-9 * * *');
    }
}
