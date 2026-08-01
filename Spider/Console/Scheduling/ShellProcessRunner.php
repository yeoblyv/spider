<?php

declare(strict_types=1);

namespace Spider\Console\Scheduling;

/** Runs a scheduled command's shell command line via passthru(), streaming its output directly to this process's own stdout. */
final class ShellProcessRunner implements ProcessRunnerInterface
{
    public function run(string $commandLine): int
    {
        // $commandLine originates only from the application's own schedule
        // definition (Private/App/schedule.php) — developer-authored
        // configuration, never request input — the same trust boundary as a
        // crontab entry, not a command-injection surface.
        passthru($commandLine, $status);

        return $status;
    }
}
