<?php

declare(strict_types=1);

namespace Tests\Unit\Console;

use PHPUnit\Framework\TestCase;
use Spider\Console\Output;

final class OutputTest extends TestCase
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

    public function test_line_writes_to_stdout_with_a_trailing_newline(): void
    {
        $stdout = $this->memoryStream();

        (new Output($stdout, $this->memoryStream()))->line('hello');

        self::assertSame('hello' . PHP_EOL, $this->contentsOf($stdout));
    }

    public function test_error_writes_to_stderr_not_stdout(): void
    {
        $stdout = $this->memoryStream();
        $stderr = $this->memoryStream();

        (new Output($stdout, $stderr))->error('boom');

        self::assertSame('', $this->contentsOf($stdout));
        self::assertStringContainsString('boom', $this->contentsOf($stderr));
    }

    public function test_info_and_warn_write_to_stdout(): void
    {
        $stdout = $this->memoryStream();
        $output = new Output($stdout, $this->memoryStream());

        $output->info('ok');
        $output->warn('careful');

        $contents = $this->contentsOf($stdout);
        self::assertStringContainsString('ok', $contents);
        self::assertStringContainsString('careful', $contents);
    }

    public function test_a_memory_stream_is_not_a_tty_so_no_color_codes_are_emitted(): void
    {
        $stdout = $this->memoryStream();

        (new Output($stdout, $this->memoryStream()))->info('plain');

        self::assertSame('plain' . PHP_EOL, $this->contentsOf($stdout));
    }
}
