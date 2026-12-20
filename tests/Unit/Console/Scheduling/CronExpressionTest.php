<?php

declare(strict_types=1);

namespace Tests\Unit\Console\Scheduling;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Spider\Console\Scheduling\CronExpression;

final class CronExpressionTest extends TestCase
{
    /**
     * Calendar used below: 2026-12-15 is a Tuesday, 2026-12-20 a Sunday,
     * 2026-12-21 a Monday, 2026-12-22 a Tuesday, 2026-12-23 a Wednesday,
     * 2026-12-26 a Saturday, 2026-12-28 a Monday, 2026-12-01 a Tuesday,
     * 2027-01-01 a Friday and 2027-02-01 a Monday.
     *
     * @return iterable<string, array{string, string, bool}>
     */
    public static function numericSchedules(): iterable
    {
        yield 'wildcard, afternoon' => ['* * * * *', '2026-03-05 13:47', true];
        yield 'wildcard, midnight' => ['* * * * *', '2026-01-01 00:00', true];
        yield 'exact time' => ['30 9 * * *', '2026-03-05 09:30', true];
        yield 'exact time, next minute' => ['30 9 * * *', '2026-03-05 09:31', false];
        yield 'exact time, next hour' => ['30 9 * * *', '2026-03-05 10:30', false];
        yield 'leading zeros' => ['00 09 * * *', '2026-03-05 09:00', true];
        yield 'step, :00' => ['*/15 * * * *', '2026-03-05 09:00', true];
        yield 'step, :45' => ['*/15 * * * *', '2026-03-05 09:45', true];
        yield 'step, :10' => ['*/15 * * * *', '2026-03-05 09:10', false];
        yield 'list, first' => ['0 9,12,17 * * *', '2026-03-05 09:00', true];
        yield 'list, last' => ['0 9,12,17 * * *', '2026-03-05 17:00', true];
        yield 'list, unlisted' => ['0 9,12,17 * * *', '2026-03-05 13:00', false];
        yield 'range, start' => ['0 9-17 * * *', '2026-03-05 09:00', true];
        yield 'range, end' => ['0 9-17 * * *', '2026-03-05 17:00', true];
        yield 'range, before' => ['0 9-17 * * *', '2026-03-05 08:00', false];
        yield 'range, after' => ['0 9-17 * * *', '2026-03-05 18:00', false];
        yield 'stepped range, start' => ['0 8-18/2 * * *', '2026-03-05 08:00', true];
        yield 'stepped range, inside' => ['0 8-18/2 * * *', '2026-03-05 10:00', true];
        yield 'stepped range, between steps' => ['0 8-18/2 * * *', '2026-03-05 09:00', false];
        yield 'stepped range, after' => ['0 8-18/2 * * *', '2026-03-05 19:00', false];
        yield 'list of ranges and steps' => ['0-4,*/20,58 * * * *', '2026-03-05 09:40', true];
        yield 'list of ranges and steps, gap' => ['0-4,*/20,58 * * * *', '2026-03-05 09:05', false];
        yield 'sunday as 0' => ['0 0 * * 0', '2026-12-20 00:00', true];
        yield 'sunday as 0, on a monday' => ['0 0 * * 0', '2026-12-21 00:00', false];
        yield 'month and day of month' => ['0 0 1 1 *', '2026-01-01 00:00', true];
        yield 'month and day of month, other month' => ['0 0 1 1 *', '2026-02-01 00:00', false];
        yield 'month and day of month, other day' => ['0 0 1 1 *', '2026-01-02 00:00', false];
    }

    #[DataProvider('numericSchedules')]
    public function test_numeric_fields_select_their_values(string $expression, string $wallClock, bool $expected): void
    {
        $this->assertCronMatch($expression, $wallClock, $expected);
    }

    /** @return iterable<string, array{string, string, bool}> */
    public static function dayNames(): iterable
    {
        yield 'MON on a monday' => ['0 0 * * MON', '2026-12-21 00:00', true];
        yield 'MON on a sunday' => ['0 0 * * MON', '2026-12-20 00:00', false];
        yield 'lower-case range on a tuesday' => ['0 0 * * mon-fri', '2026-12-22 00:00', true];
        yield 'lower-case range on a sunday' => ['0 0 * * mon-fri', '2026-12-20 00:00', false];
        yield 'lower-case range on a saturday' => ['0 0 * * mon-fri', '2026-12-26 00:00', false];
        yield 'mixed-case list on a saturday' => ['0 0 * * Sat,sUn', '2026-12-26 00:00', true];
        yield 'mixed-case list on a sunday' => ['0 0 * * Sat,sUn', '2026-12-20 00:00', true];
        yield 'mixed-case list on a friday' => ['0 0 * * Sat,sUn', '2027-01-01 00:00', false];
        yield 'name and number in one range' => ['0 0 * * TUE-5', '2027-01-01 00:00', true];
        yield 'stepped name range' => ['0 0 * * MON-FRI/2', '2027-01-01 00:00', true];
        yield 'stepped name range, skipped day' => ['0 0 * * MON-FRI/2', '2026-12-22 00:00', false];
    }

    #[DataProvider('dayNames')]
    public function test_day_names_select_their_weekday(string $expression, string $wallClock, bool $expected): void
    {
        $this->assertCronMatch($expression, $wallClock, $expected);
    }

    /** @return iterable<string, array{string, string, bool}> */
    public static function sundayAsSeven(): iterable
    {
        yield '7 on a sunday' => ['0 0 * * 7', '2026-12-20 00:00', true];
        yield '7 on a monday' => ['0 0 * * 7', '2026-12-21 00:00', false];
        yield 'range up to 7 on a sunday' => ['0 0 * * 5-7', '2026-12-20 00:00', true];
        yield 'range up to 7 on a friday' => ['0 0 * * 5-7', '2027-01-01 00:00', true];
        yield 'range up to 7 on a monday' => ['0 0 * * 5-7', '2026-12-21 00:00', false];
        yield '0-7 on a monday' => ['0 0 * * 0-7', '2026-12-21 00:00', true];
    }

    #[DataProvider('sundayAsSeven')]
    public function test_day_of_week_7_is_sunday(string $expression, string $wallClock, bool $expected): void
    {
        $this->assertCronMatch($expression, $wallClock, $expected);
    }

    /** @return iterable<string, array{string, string, bool}> */
    public static function monthNames(): iterable
    {
        yield 'JAN in january' => ['0 0 1 JAN *', '2027-01-01 00:00', true];
        yield 'JAN in february' => ['0 0 1 JAN *', '2027-02-01 00:00', false];
        yield 'lower-case range in february' => ['0 0 1 jan-mar *', '2027-02-01 00:00', true];
        yield 'lower-case range in december' => ['0 0 1 jan-mar *', '2026-12-01 00:00', false];
        yield 'mixed-case name in december' => ['0 0 1 Dec *', '2026-12-01 00:00', true];
    }

    #[DataProvider('monthNames')]
    public function test_month_names_select_their_month(string $expression, string $wallClock, bool $expected): void
    {
        $this->assertCronMatch($expression, $wallClock, $expected);
    }

    /** @return iterable<string, array{string, string, bool}> */
    public static function singleValueSteps(): iterable
    {
        yield '5/15 at :05' => ['5/15 * * * *', '2026-03-05 09:05', true];
        yield '5/15 at :20' => ['5/15 * * * *', '2026-03-05 09:20', true];
        yield '5/15 at :50' => ['5/15 * * * *', '2026-03-05 09:50', true];
        yield '5/15 at :00' => ['5/15 * * * *', '2026-03-05 09:00', false];
        yield '5/15 at :10' => ['5/15 * * * *', '2026-03-05 09:10', false];
        yield '10/6 in the hour field at 22:00' => ['0 10/6 * * *', '2026-03-05 22:00', true];
        yield '10/6 in the hour field at 04:00' => ['0 10/6 * * *', '2026-03-05 04:00', false];
    }

    #[DataProvider('singleValueSteps')]
    public function test_a_single_value_with_a_step_runs_to_the_field_maximum(string $expression, string $wallClock, bool $expected): void
    {
        $this->assertCronMatch($expression, $wallClock, $expected);
    }

    /** @return iterable<string, array{string, string, bool}> */
    public static function dayFieldCombinations(): iterable
    {
        yield 'both restricted, day of month only' => ['0 0 1 * 1', '2027-01-01 00:00', true];
        yield 'both restricted, day of week only' => ['0 0 1 * 1', '2026-12-21 00:00', true];
        yield 'both restricted, both' => ['0 0 1 * 1', '2027-02-01 00:00', true];
        yield 'both restricted, neither' => ['0 0 1 * 1', '2026-12-22 00:00', false];
        yield 'both restricted, names' => ['0 0 1,15 * FRI', '2026-12-15 00:00', true];
        yield 'day of month restricted, matching day' => ['0 0 1 * *', '2027-01-01 00:00', true];
        yield 'day of month restricted, other day' => ['0 0 1 * *', '2026-12-21 00:00', false];
        yield 'day of week restricted, matching day' => ['0 0 * * 1', '2026-12-21 00:00', true];
        yield 'day of week restricted, other day' => ['0 0 * * 1', '2027-01-01 00:00', false];
        yield 'stepped wildcard day of month, both match' => ['0 0 */2 * 1', '2026-12-21 00:00', true];
        yield 'stepped wildcard day of month, weekday only' => ['0 0 */2 * 1', '2026-12-28 00:00', false];
        yield 'stepped wildcard day of month, odd day only' => ['0 0 */2 * 1', '2026-12-23 00:00', false];
        yield 'stepped wildcard day of week, both match' => ['0 0 1 * */2', '2026-12-01 00:00', true];
        yield 'stepped wildcard day of week, day of month only' => ['0 0 1 * */2', '2027-01-01 00:00', false];
        yield 'month still applies with both restricted' => ['0 0 1 JAN MON', '2026-12-21 00:00', false];
    }

    #[DataProvider('dayFieldCombinations')]
    public function test_restricted_day_fields_match_when_either_matches(string $expression, string $wallClock, bool $expected): void
    {
        $this->assertCronMatch($expression, $wallClock, $expected);
    }

    public function test_a_time_is_matched_in_its_own_timezone(): void
    {
        $cron = CronExpression::parse('0 0 * * MON');
        $tokyoMidnight = new \DateTimeImmutable('2026-12-21 00:00', new \DateTimeZone('Asia/Tokyo'));

        self::assertTrue($cron->matches($tokyoMidnight));
        self::assertFalse($cron->matches($tokyoMidnight->setTimezone(new \DateTimeZone('UTC'))));
    }

    /** @return iterable<string, array{string, string}> */
    public static function invalidFields(): iterable
    {
        yield 'word' => ['abc * * * *', 'minute'];
        yield 'number with a suffix' => ['5x * * * *', 'minute'];
        yield 'negative number' => ['-5 * * * *', 'minute'];
        yield 'signed number' => ['+5 * * * *', 'minute'];
        yield 'decimal' => ['1.5 * * * *', 'minute'];
        yield 'empty list item' => ['1,,2 * * * *', 'minute'];
        yield 'trailing comma' => ['1, * * * *', 'minute'];
        yield 'leading comma' => [',1 * * * *', 'minute'];
        yield 'double wildcard' => ['** * * * *', 'minute'];
        yield 'range from a wildcard' => ['*-5 * * * *', 'minute'];
        yield 'open range' => ['1- * * * *', 'minute'];
        yield 'three-part range' => ['1-2-3 * * * *', 'minute'];
        yield 'zero step' => ['*/0 * * * *', 'minute'];
        yield 'zero step on a value' => ['5/0 * * * *', 'minute'];
        yield 'empty step' => ['*/ * * * *', 'minute'];
        yield 'step without a range' => ['/5 * * * *', 'minute'];
        yield 'two steps' => ['1-5/2/3 * * * *', 'minute'];
        yield 'named step' => ['* * * * */MON', 'day-of-week'];
        yield 'step above the field maximum' => ['*/60 * * * *', 'minute'];
        yield 'minute above range' => ['60 * * * *', 'minute'];
        yield 'huge number' => ['99999999999999999999 * * * *', 'minute'];
        yield 'hour above range' => ['0 24 * * *', 'hour'];
        yield 'reversed hour range' => ['0 17-9 * * *', 'hour'];
        yield 'day of month zero' => ['0 0 0 * *', 'day-of-month'];
        yield 'day of month above range' => ['0 0 32 * *', 'day-of-month'];
        yield 'day name in day of month' => ['0 0 MON * *', 'day-of-month'];
        yield 'last day of month' => ['0 0 L * *', 'day-of-month'];
        yield 'month zero' => ['0 0 1 0 *', 'month'];
        yield 'month above range' => ['0 0 1 13 *', 'month'];
        yield 'unknown month name' => ['0 0 1 FOO *', 'month'];
        yield 'day name in month' => ['0 0 1 MON *', 'month'];
        yield 'full month name' => ['0 0 1 January *', 'month'];
        yield 'day of week above range' => ['0 0 * * 8', 'day-of-week'];
        yield 'month name in day of week' => ['0 0 * * JAN', 'day-of-week'];
        yield 'full day name' => ['0 0 * * Monday', 'day-of-week'];
        yield 'reversed day name range' => ['0 0 * * SAT-SUN', 'day-of-week'];
        yield 'question mark' => ['0 0 * * ?', 'day-of-week'];
        yield 'nth weekday' => ['0 0 * * 1#2', 'day-of-week'];
    }

    #[DataProvider('invalidFields')]
    public function test_an_invalid_field_is_rejected_by_name(string $expression, string $field): void
    {
        try {
            CronExpression::parse($expression);
        } catch (\InvalidArgumentException $e) {
            self::assertStringContainsString("Invalid {$field} field", $e->getMessage());
            self::assertStringContainsString("\"{$expression}\"", $e->getMessage());

            return;
        }

        self::fail("Expected \"{$expression}\" to be rejected.");
    }

    /** @return iterable<string, array{string}> */
    public static function wrongFieldCounts(): iterable
    {
        yield 'empty' => [''];
        yield 'blank' => ['   '];
        yield 'four fields' => ['* * * *'];
        yield 'six fields' => ['0 * * * * *'];
        yield 'macro' => ['@daily'];
    }

    #[DataProvider('wrongFieldCounts')]
    public function test_an_expression_without_exactly_five_fields_is_rejected(string $expression): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('exactly 5 fields');

        CronExpression::parse($expression);
    }

    public function test_fields_may_be_separated_by_any_whitespace(): void
    {
        $cron = CronExpression::parse("  30\t9  * *\t* ");

        self::assertTrue($cron->matches(new \DateTimeImmutable('2026-03-05 09:30', new \DateTimeZone('UTC'))));
    }

    /**
     * Matching reads the wall clock of the time it is given, so the same
     * wall-clock time gives the same answer in any timezone.
     */
    private function assertCronMatch(string $expression, string $wallClock, bool $expected): void
    {
        $cron = CronExpression::parse($expression);

        foreach (['UTC', 'Asia/Tokyo'] as $zone) {
            self::assertSame(
                $expected,
                $cron->matches(new \DateTimeImmutable($wallClock, new \DateTimeZone($zone))),
                "\"{$expression}\" at {$wallClock} {$zone}",
            );
        }
    }
}
