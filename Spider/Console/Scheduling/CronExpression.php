<?php

declare(strict_types=1);

namespace Spider\Console\Scheduling;

/**
 * A standard 5-field cron expression (minute hour day-of-month month
 * day-of-week), supporting the wildcard, exact values, lists ("1,2,3"),
 * ranges ("1-5"), and steps ("star-slash-5", "1-10/2").
 */
final class CronExpression
{
    /**
     * @param list<int> $minutes
     * @param list<int> $hours
     * @param list<int> $daysOfMonth
     * @param list<int> $months
     * @param list<int> $daysOfWeek 0 (Sunday) through 6 (Saturday), matching DateTimeImmutable's "w" format.
     */
    private function __construct(
        private readonly array $minutes,
        private readonly array $hours,
        private readonly array $daysOfMonth,
        private readonly array $months,
        private readonly array $daysOfWeek,
    ) {
    }

    /** @throws \InvalidArgumentException When $expression doesn't have exactly 5 fields, or a field's value is out of range. */
    public static function parse(string $expression): self
    {
        $fields = preg_split('/\s+/', trim($expression));
        if ($fields === false || count($fields) !== 5) {
            throw new \InvalidArgumentException("Cron expression must have exactly 5 fields: \"{$expression}\"");
        }

        [$minute, $hour, $dayOfMonth, $month, $dayOfWeek] = $fields;

        return new self(
            self::parseField($minute, 0, 59),
            self::parseField($hour, 0, 23),
            self::parseField($dayOfMonth, 1, 31),
            self::parseField($month, 1, 12),
            self::parseField($dayOfWeek, 0, 6),
        );
    }

    public function matches(\DateTimeImmutable $when): bool
    {
        return in_array((int)$when->format('i'), $this->minutes, true)
            && in_array((int)$when->format('G'), $this->hours, true)
            && in_array((int)$when->format('j'), $this->daysOfMonth, true)
            && in_array((int)$when->format('n'), $this->months, true)
            && in_array((int)$when->format('w'), $this->daysOfWeek, true);
    }

    /** @return list<int> */
    private static function parseField(string $field, int $min, int $max): array
    {
        $values = [];
        foreach (explode(',', $field) as $part) {
            $values = [...$values, ...self::parsePart($part, $min, $max)];
        }
        sort($values);

        return array_values(array_unique($values));
    }

    /** @return list<int> */
    private static function parsePart(string $part, int $min, int $max): array
    {
        $step = 1;
        if (str_contains($part, '/')) {
            [$part, $stepPart] = explode('/', $part, 2);
            $step = (int)$stepPart;
            if ($step < 1) {
                throw new \InvalidArgumentException("Invalid cron step: \"{$stepPart}\"");
            }
        }

        if ($part === '*') {
            $rangeMin = $min;
            $rangeMax = $max;
        } elseif (str_contains($part, '-')) {
            [$rangeMinPart, $rangeMaxPart] = explode('-', $part, 2);
            $rangeMin = (int)$rangeMinPart;
            $rangeMax = (int)$rangeMaxPart;
        } else {
            $rangeMin = $rangeMax = (int)$part;
        }

        if ($rangeMin < $min || $rangeMax > $max || $rangeMin > $rangeMax) {
            throw new \InvalidArgumentException("Invalid cron field value: \"{$part}\" (expected {$min}-{$max})");
        }

        $result = [];
        for ($i = $rangeMin; $i <= $rangeMax; $i += $step) {
            $result[] = $i;
        }

        return $result;
    }
}
