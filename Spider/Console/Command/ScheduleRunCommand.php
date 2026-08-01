<?php

declare(strict_types=1);

namespace Spider\Console\Command;

use Psr\Clock\ClockInterface;
use Spider\Console\CommandInterface;
use Spider\Console\Input;
use Spider\Console\Output;
use Spider\Console\Scheduling\ProcessRunnerInterface;
use Spider\Console\Scheduling\Schedule;
use Spider\Path\PathProvider;

/**
 * Runs every scheduled command due at the current minute. Invoke this once a
 * minute from a real system cron entry (`* * * * * cd /path/to/app && php
 * bin/spider schedule:run`); it does not loop or sleep itself.
 *
 * Tasks are defined in Private/App/schedule.php, which must return a
 * callable(Schedule): void — kept out of the framework itself since which
 * tasks to run, and when, is entirely application-specific.
 */
final class ScheduleRunCommand implements CommandInterface
{
    public function __construct(
        private readonly PathProvider $paths,
        private readonly ClockInterface $clock,
        private readonly ProcessRunnerInterface $runner,
    ) {
    }

    public function name(): string
    {
        return 'schedule:run';
    }

    public function description(): string
    {
        return 'Run every scheduled command due right now (invoke once a minute from system cron).';
    }

    public function handle(Input $input, Output $output): int
    {
        $schedule = new Schedule();
        if (!$this->define($schedule, $output)) {
            return 1;
        }

        $due = $schedule->due($this->clock->now());
        if ($due === []) {
            $output->line('No scheduled commands due.');

            return 0;
        }

        $exitCode = 0;
        foreach ($due as $scheduled) {
            $output->info("Running: {$scheduled->commandLine()}");
            $status = $this->runner->run($scheduled->commandLine());
            if ($status !== 0) {
                $output->error("Exited {$status}: {$scheduled->commandLine()}");
                $exitCode = 1;
            }
        }

        return $exitCode;
    }

    private function define(Schedule $schedule, Output $output): bool
    {
        $file = $this->paths->getBasePath('private') . '/App/schedule.php';
        if (!is_file($file)) {
            return true;
        }

        $define = require $file;
        if (!is_callable($define)) {
            $output->error("\"{$file}\" must return a callable(Schedule): void.");

            return false;
        }

        $define($schedule);

        return true;
    }
}
