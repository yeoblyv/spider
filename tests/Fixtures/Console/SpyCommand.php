<?php

declare(strict_types=1);

namespace Tests\Fixtures\Console;

use Spider\Console\CommandInterface;
use Spider\Console\Input;
use Spider\Console\Output;

/** Records whether/how it was invoked, per docs/testing.md §4. */
final class SpyCommand implements CommandInterface
{
    public bool $wasHandled = false;
    public ?Input $lastInput = null;

    public function __construct(
        private readonly string $name = 'spy:run',
        private readonly string $description = 'A spy command for tests.',
        private readonly int $exitCode = 0,
    ) {
    }

    public function name(): string
    {
        return $this->name;
    }

    public function description(): string
    {
        return $this->description;
    }

    public function handle(Input $input, Output $output): int
    {
        $this->wasHandled = true;
        $this->lastInput = $input;

        return $this->exitCode;
    }
}
