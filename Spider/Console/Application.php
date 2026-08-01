<?php

declare(strict_types=1);

namespace Spider\Console;

/** The `spider` console kernel: registers commands, dispatches argv to one, prints help. */
final class Application
{
    /** @var array<string, CommandInterface> */
    private array $commands = [];

    public function register(CommandInterface $command): void
    {
        $this->commands[$command->name()] = $command;
    }

    /** @param list<string> $argv Everything after the script name (i.e. $argv without index 0). */
    public function run(array $argv, Output $output): int
    {
        $name = $argv[0] ?? null;

        if ($name === null || $name === '--help' || $name === '-h') {
            $this->printHelp($output);

            return 0;
        }

        $command = $this->commands[$name] ?? null;
        if ($command === null) {
            $output->error("Unknown command: \"{$name}\".");
            $this->printHelp($output);

            return 1;
        }

        return $command->handle(new Input(array_slice($argv, 1)), $output);
    }

    private function printHelp(Output $output): void
    {
        $output->line('Available commands:');
        foreach ($this->commands as $command) {
            $output->line(sprintf('  %-20s %s', $command->name(), $command->description()));
        }
    }
}
