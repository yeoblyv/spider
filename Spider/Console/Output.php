<?php

declare(strict_types=1);

namespace Spider\Console;

/** Minimal console output: plain lines to stdout/stderr, with color applied only when the output stream is a real terminal and NO_COLOR isn't set. */
final class Output
{
    /** @var resource */
    private $stdout;
    /** @var resource */
    private $stderr;

    /**
     * @param resource|null $stdout Defaults to the real STDOUT; a test passes a memory stream instead.
     * @param resource|null $stderr Defaults to the real STDERR; a test passes a memory stream instead.
     */
    public function __construct($stdout = null, $stderr = null)
    {
        $this->stdout = $stdout ?? STDOUT;
        $this->stderr = $stderr ?? STDERR;
    }

    public function line(string $text = ''): void
    {
        fwrite($this->stdout, $text . PHP_EOL);
    }

    public function info(string $text): void
    {
        $this->line($this->colorize($text, '32'));
    }

    public function warn(string $text): void
    {
        $this->line($this->colorize($text, '33'));
    }

    public function error(string $text): void
    {
        fwrite($this->stderr, $this->colorize($text, '31') . PHP_EOL);
    }

    private function colorize(string $text, string $code): string
    {
        if (!$this->supportsColor()) {
            return $text;
        }

        return "\033[{$code}m{$text}\033[0m";
    }

    private function supportsColor(): bool
    {
        return getenv('NO_COLOR') === false && function_exists('stream_isatty') && @stream_isatty($this->stdout);
    }
}
