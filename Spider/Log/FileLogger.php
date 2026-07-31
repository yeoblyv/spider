<?php

declare(strict_types=1);

namespace Spider\Log;

final class FileLogger extends AbstractLogger
{
    private string $dir;
    private string $channel;
    private string $minLevel;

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

    public function __construct(string $directory, string $channel = 'app', string $minLevel = LogLevel::DEBUG)
    {
        $this->dir = rtrim($directory, DIRECTORY_SEPARATOR);
        $this->channel = $channel;
        $this->minLevel = $minLevel;
        if (!is_dir($this->dir)) {
            @mkdir($this->dir, 0775, true);
        }
    }

    /** @param array<string, mixed> $context */
    public function log($level, $message, array $context = []): void
    {
        $level = (string)$level;
        if (!isset($this->order[$level])) {
            return;
        }
        if ($this->order[$level] > $this->order[$this->minLevel]) {
            return;
        }

        $date = new \DateTimeImmutable('now');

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
