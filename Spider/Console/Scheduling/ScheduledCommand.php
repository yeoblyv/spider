<?php

declare(strict_types=1);

namespace Spider\Console\Scheduling;

/** One entry in a Schedule: a shell command line and the cron expression it runs on. Fluent helpers cover the common cases; cron() takes any 5-field expression directly. */
final class ScheduledCommand
{
    private string $expression = '* * * * *';

    public function __construct(private readonly string $commandLine)
    {
    }

    public function commandLine(): string
    {
        return $this->commandLine;
    }

    public function expression(): string
    {
        return $this->expression;
    }

    /**
     * Runs the command on a five-field cron schedule. The expression is
     * checked here, so a mistake fails where the schedule is defined rather
     * than when schedule:run evaluates it.
     *
     * @throws \InvalidArgumentException When $expression is not a valid cron expression.
     */
    public function cron(string $expression): self
    {
        CronExpression::parse($expression);
        $this->expression = $expression;

        return $this;
    }

    public function everyMinute(): self
    {
        return $this->cron('* * * * *');
    }

    public function everyFiveMinutes(): self
    {
        return $this->cron('*/5 * * * *');
    }

    public function everyFifteenMinutes(): self
    {
        return $this->cron('*/15 * * * *');
    }

    public function everyThirtyMinutes(): self
    {
        return $this->cron('*/30 * * * *');
    }

    public function hourly(): self
    {
        return $this->cron('0 * * * *');
    }

    public function hourlyAt(int $minute): self
    {
        return $this->cron("{$minute} * * * *");
    }

    public function daily(): self
    {
        return $this->cron('0 0 * * *');
    }

    /** @param string $time "HH:MM", e.g. "13:30". */
    public function dailyAt(string $time): self
    {
        [$hour, $minute] = array_pad(explode(':', $time, 2), 2, '0');

        return $this->cron("{$minute} {$hour} * * *");
    }

    public function weekly(): self
    {
        return $this->cron('0 0 * * 0');
    }

    public function monthly(): self
    {
        return $this->cron('0 0 1 * *');
    }

    public function isDueAt(\DateTimeImmutable $now): bool
    {
        return CronExpression::parse($this->expression)->matches($now);
    }
}
