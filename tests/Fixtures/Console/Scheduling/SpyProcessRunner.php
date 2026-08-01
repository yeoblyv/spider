<?php

declare(strict_types=1);

namespace Tests\Fixtures\Console\Scheduling;

use Spider\Console\Scheduling\ProcessRunnerInterface;

/** Records every command it was asked to run instead of actually running it, per docs/testing.md §4. */
final class SpyProcessRunner implements ProcessRunnerInterface
{
    /** @var list<string> */
    private array $ran = [];

    public function __construct(private readonly int $exitStatus = 0)
    {
    }

    public function run(string $commandLine): int
    {
        $this->ran[] = $commandLine;

        return $this->exitStatus;
    }

    /** @return list<string> */
    public function ran(): array
    {
        return $this->ran;
    }
}
