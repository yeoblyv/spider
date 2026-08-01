<?php

declare(strict_types=1);

namespace Spider\Console\Scheduling;

interface ProcessRunnerInterface
{
    /** @return int The process's exit status. */
    public function run(string $commandLine): int;
}
