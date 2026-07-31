<?php

declare(strict_types=1);

namespace Spider\Log;

use Psr\Clock\ClockInterface;
use Psr\Log\InvalidArgumentException;
use Psr\Log\LogLevel;
use Spider\Clock\SystemClock;

final class FileLogger extends AbstractLogger
{
    private string $dir;
    private string $channel;
    private string $minLevel;
    private ClockInterface $clock;

    /** @var array<string,int> */
    private array $order = [
        LogLevel::EMERGENCY => 0,
        LogLevel::ALERT => 1,
        LogLevel::CRITICAL => 2,
        LogLevel::ERROR => 3,
        LogLevel::WARNING => 4,
        LogLevel::NOTICE => 5,
        LogLevel::INFO => 6,
        LogLevel::DEBUG => 7,
    ];

    public function __construct(
        string $directory,
        string $channel = 'app',
        string $minLevel = LogLevel::DEBUG,
        ?ClockInterface $clock = null
    ) {
        $this->dir = rtrim($directory, DIRECTORY_SEPARATOR);
        $this->channel = $channel;
        $this->minLevel = $minLevel;
        $this->clock = $clock ?? new SystemClock();
        if (!is_dir($this->dir)) {
            @mkdir($this->dir, 0775, true);
        }
    }

    /**
     * @param mixed                $level
     * @param array<string, mixed> $context
     * @throws InvalidArgumentException When $level is not a recognized PSR-3 level.
     */
    public function log($level, string|\Stringable $message, array $context = []): void
    {
        $level = (string)$level;
        if (!isset($this->order[$level])) {
            throw new InvalidArgumentException("Unrecognized log level: {$level}");
        }
        if ($this->order[$level] > $this->order[$this->minLevel]) {
            return;
        }

        $date = $this->clock->now();

        $line = sprintf(
            "[%s] %s.%s: %s %s\n",
            $date->format('Y-m-d H:i:s'),
            $this->channel,
            strtoupper($level),
            $this->interpolate($message, $context),
            $this->formatExtras($context)
        );

        $file = $this->dir . DIRECTORY_SEPARATOR . $this->channel . '-' . $date->format('Y-m-d') . '.log';
        $fh = @fopen($file, 'ab');
        if (!$fh) {
            return;
        }
        @flock($fh, LOCK_EX);
        @fwrite($fh, $line);
        @flock($fh, LOCK_UN);
        @fclose($fh);
    }

    /** @param array<string, mixed> $context */
    private function formatExtras(array $context): string
    {
        if (array_key_exists('exception', $context)) {
            // Already rendered into the message/trace; drop it to avoid duplication.
            unset($context['exception']);
        }
        if (!$context) {
            return '';
        }
        return json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '';
    }
}
