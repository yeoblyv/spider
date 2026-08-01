<?php

declare(strict_types=1);

namespace Spider\Console;

interface CommandInterface
{
    /** The name typed on the command line, e.g. "route:cache". */
    public function name(): string;

    public function description(): string;

    /** @return int A process exit code (0 = success). */
    public function handle(Input $input, Output $output): int;
}
