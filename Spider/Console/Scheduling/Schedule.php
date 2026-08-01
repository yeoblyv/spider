<?php

declare(strict_types=1);

namespace Spider\Console\Scheduling;

/**
 * An application's recurring tasks, built once per {@see \Spider\Console\Command\ScheduleRunCommand}
 * invocation from its schedule definition. Fluent: `$schedule->command('php bin/spider route:cache')->daily();`.
 */
final class Schedule
{
    /** @var list<ScheduledCommand> */
    private array $commands = [];

    public function command(string $commandLine): ScheduledCommand
    {
        $scheduled = new ScheduledCommand($commandLine);
        $this->commands[] = $scheduled;

        return $scheduled;
    }

    /** @return list<ScheduledCommand> */
    public function commands(): array
    {
        return $this->commands;
    }

    /** @return list<ScheduledCommand> Every command due to run at $now. */
    public function due(\DateTimeImmutable $now): array
    {
        return array_values(array_filter(
            $this->commands,
            static fn (ScheduledCommand $c): bool => $c->isDueAt($now)
        ));
    }
}
