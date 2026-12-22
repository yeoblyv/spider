<?php

declare(strict_types=1);

namespace Spider\Console\Scheduling;

/**
 * A standard five-field cron expression: minute (0-59), hour (0-23), day of
 * month (1-31), month (1-12 or `JAN`-`DEC`) and day of week (0-7 or
 * `SUN`-`SAT`, where 0 and 7 are both Sunday). Names are three letters in
 * any case.
 *
 * A field is a comma-separated list of items. An item is `*` for every value,
 * a value (`5`, `MON`) or an inclusive range (`1-5`, `MON-FRI`), optionally
 * followed by a step `/n` that keeps every n-th value from the start: after
 * `*` from the field's minimum, after a range up to its end, and after a
 * single value up to the field's maximum, so `5/15` in the minute field is
 * 5, 20, 35 and 50. A step is a number from 1 to the field's maximum.
 *
 * When both the day-of-month and the day-of-week field are restricted
 * (neither contains `*`), a day matches if either field matches, as in cron:
 * `0 0 1,15 * FRI` runs on the 1st, on the 15th and on every Friday.
 * Otherwise a day must match both fields, so the restricted one decides.
 *
 * Anything else, such as `?`, `L`, `#`, macros like `@daily`, full names,
 * empty list items, reversed ranges or a value out of range, is rejected
 * when the expression is parsed.
 */
final class CronExpression
{
    private const MONTH_NAMES = [
        'JAN' => 1, 'FEB' => 2, 'MAR' => 3, 'APR' => 4, 'MAY' => 5, 'JUN' => 6,
        'JUL' => 7, 'AUG' => 8, 'SEP' => 9, 'OCT' => 10, 'NOV' => 11, 'DEC' => 12,
    ];

    private const DAY_NAMES = [
        'SUN' => 0, 'MON' => 1, 'TUE' => 2, 'WED' => 3, 'THU' => 4, 'FRI' => 5, 'SAT' => 6,
    ];

    /**
     * @param array<int, true> $minutes
     * @param array<int, true> $hours
     * @param array<int, true> $daysOfMonth
     * @param array<int, true> $months
     * @param array<int, true> $daysOfWeek 0 (Sunday) through 6 (Saturday), matching DateTimeImmutable's "w" format.
     * @param bool $eitherDayMatches Both day fields are restricted, so a day matching either of them is enough.
     */
    private function __construct(
        private readonly array $minutes,
        private readonly array $hours,
        private readonly array $daysOfMonth,
        private readonly array $months,
        private readonly array $daysOfWeek,
        private readonly bool $eitherDayMatches,
    ) {
    }

    /**
     * @throws \InvalidArgumentException When $expression does not have exactly five fields, or a field
     *                                   holds anything but the syntax described on the class; the message
     *                                   names the field.
     */
    public static function parse(string $expression): self
    {
        $fields = preg_split('/\s+/', trim($expression));
        if ($fields === false || count($fields) !== 5) {
            throw new \InvalidArgumentException(
                "Cron expression must have exactly 5 fields (minute hour day-of-month month day-of-week): \"{$expression}\""
            );
        }

        [$minute, $hour, $dayOfMonth, $month, $dayOfWeek] = $fields;

        $daysOfWeek = self::parseField($expression, 'day-of-week', $dayOfWeek, 0, 7, self::DAY_NAMES);
        if (isset($daysOfWeek[7])) {
            unset($daysOfWeek[7]);
            $daysOfWeek[0] = true;
        }

        return new self(
            self::parseField($expression, 'minute', $minute, 0, 59),
            self::parseField($expression, 'hour', $hour, 0, 23),
            self::parseField($expression, 'day-of-month', $dayOfMonth, 1, 31),
            self::parseField($expression, 'month', $month, 1, 12, self::MONTH_NAMES),
            $daysOfWeek,
            !str_contains($dayOfMonth, '*') && !str_contains($dayOfWeek, '*'),
        );
    }

    /** Whether $when falls on a scheduled minute, read on its own wall clock; seconds are ignored. */
    public function matches(\DateTimeImmutable $when): bool
    {
        [$minute, $hour, $dayOfMonth, $month, $dayOfWeek] = array_map('intval', explode(' ', $when->format('i G j n w')));

        if (!isset($this->minutes[$minute], $this->hours[$hour], $this->months[$month])) {
            return false;
        }

        $dayOfMonthMatches = isset($this->daysOfMonth[$dayOfMonth]);
        $dayOfWeekMatches = isset($this->daysOfWeek[$dayOfWeek]);

        return $this->eitherDayMatches
            ? $dayOfMonthMatches || $dayOfWeekMatches
            : $dayOfMonthMatches && $dayOfWeekMatches;
    }

    /**
     * @param array<string, int> $names Upper-case names accepted in place of numbers.
     * @return array<int, true>
     */
    private static function parseField(string $expression, string $field, string $text, int $min, int $max, array $names = []): array
    {
        $fail = static fn (string $reason): \InvalidArgumentException => new \InvalidArgumentException(
            "Invalid {$field} field \"{$text}\" in cron expression \"{$expression}\": {$reason}."
        );

        $values = [];
        foreach (explode(',', $text) as $item) {
            if ($item === '') {
                throw $fail('empty list item');
            }

            $parts = explode('/', $item);
            if (count($parts) > 2) {
                throw $fail("\"{$item}\" has more than one step");
            }

            $range = $parts[0];
            $step = 1;
            if (isset($parts[1])) {
                if (preg_match('/^[0-9]+$/', $parts[1]) !== 1 || (int)$parts[1] < 1 || (int)$parts[1] > $max) {
                    throw $fail("step \"{$parts[1]}\" is not a number from 1 to {$max}");
                }
                $step = (int)$parts[1];
            }

            if ($range === '*') {
                $from = $min;
                $to = $max;
            } else {
                $bounds = explode('-', $range);
                if (count($bounds) > 2 || in_array('', $bounds, true)) {
                    throw $fail("\"{$item}\" is not \"*\", a value or a range");
                }

                $from = self::value($bounds[0], $min, $max, $names, $fail);
                if (isset($bounds[1])) {
                    $to = self::value($bounds[1], $min, $max, $names, $fail);
                    if ($from > $to) {
                        throw $fail("range \"{$range}\" ends before it starts");
                    }
                } else {
                    // A single value with a step runs to the field's maximum, as in "5/15".
                    $to = isset($parts[1]) ? $max : $from;
                }
            }

            for ($value = $from; $value <= $to; $value += $step) {
                $values[$value] = true;
            }
        }

        return $values;
    }

    /**
     * @param array<string, int> $names
     * @param \Closure(string): \InvalidArgumentException $fail
     */
    private static function value(string $token, int $min, int $max, array $names, \Closure $fail): int
    {
        if (preg_match('/^[0-9]+$/', $token) === 1) {
            // An overlong number saturates at PHP_INT_MAX and fails the range check.
            $value = (int)$token;
            if ($value >= $min && $value <= $max) {
                return $value;
            }
        } elseif (isset($names[strtoupper($token)])) {
            return $names[strtoupper($token)];
        }

        $expected = "a number from {$min} to {$max}";
        if ($names !== []) {
            $expected .= ' or a name from ' . array_key_first($names) . ' to ' . array_key_last($names);
        }

        throw $fail("\"{$token}\" is not {$expected}");
    }
}
