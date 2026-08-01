<?php

declare(strict_types=1);

namespace Tests\Unit\Console;

use PHPUnit\Framework\TestCase;
use Spider\Console\Application;
use Spider\Console\Output;
use Tests\Fixtures\Console\SpyCommand;

final class ApplicationTest extends TestCase
{
    /** @return resource */
    private function memoryStream()
    {
        $stream = fopen('php://memory', 'r+');
        self::assertNotFalse($stream);

        return $stream;
    }

    /** @param resource $stream */
    private function contentsOf($stream): string
    {
        rewind($stream);

        return stream_get_contents($stream) ?: '';
    }

    public function test_a_registered_command_is_dispatched_with_the_remaining_argv(): void
    {
        $app = new Application();
        $command = new SpyCommand('make:controller');
        $app->register($command);

        $exit = $app->run(['make:controller', 'Widget', '--force'], new Output($this->memoryStream(), $this->memoryStream()));

        self::assertSame(0, $exit);
        self::assertTrue($command->wasHandled);
        self::assertNotNull($command->lastInput);
        self::assertSame(['Widget'], $command->lastInput->arguments());
        self::assertTrue($command->lastInput->option('force'));
    }

    public function test_the_commands_own_exit_code_is_returned(): void
    {
        $app = new Application();
        $app->register(new SpyCommand('failing', exitCode: 1));

        $exit = $app->run(['failing'], new Output($this->memoryStream(), $this->memoryStream()));

        self::assertSame(1, $exit);
    }

    public function test_an_unknown_command_errors_and_returns_a_nonzero_exit_code(): void
    {
        $app = new Application();
        $stderr = $this->memoryStream();

        $exit = $app->run(['nope'], new Output($this->memoryStream(), $stderr));

        self::assertSame(1, $exit);
        self::assertStringContainsString('Unknown command', $this->contentsOf($stderr));
    }

    public function test_no_command_prints_help_and_returns_zero(): void
    {
        $app = new Application();
        $app->register(new SpyCommand('make:controller', 'Generate a controller.'));
        $stdout = $this->memoryStream();

        $exit = $app->run([], new Output($stdout, $this->memoryStream()));

        self::assertSame(0, $exit);
        self::assertStringContainsString('make:controller', $this->contentsOf($stdout));
        self::assertStringContainsString('Generate a controller.', $this->contentsOf($stdout));
    }

    public function test_help_flag_prints_help_without_running_any_command(): void
    {
        $app = new Application();
        $command = new SpyCommand();
        $app->register($command);

        $app->run(['--help'], new Output($this->memoryStream(), $this->memoryStream()));

        self::assertFalse($command->wasHandled);
    }
}
