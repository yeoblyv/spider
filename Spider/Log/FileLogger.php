<?php

declare(strict_types=1);

namespace Spider\Log;

use Psr\Clock\ClockInterface;
use Psr\Log\InvalidArgumentException;
use Psr\Log\LogLevel;
use Spider\Clock\SystemClock;

/**
 * Writes PSR-3 entries to one file per channel and day,
 * `<channel>-YYYY-MM-DD.log` under the given directory.
 *
 * An entry is one line, `[Y-m-d H:i:s] <channel>.<LEVEL>: <message> <context
 * as JSON>`, followed by continuation lines indented by two spaces when the
 * context holds an `exception`: a \Throwable (with up to five previous
 * exceptions) or the type/code/file/line/trace array Spider's error handlers
 * pass. Line breaks and other control characters in the message are
 * escaped, so logged input cannot start a line of its own.
 *
 * Context values under keys that look secret (password, token, cookie,
 * authorization, ...) are written as `[redacted]`.
 *
 * When the file cannot be opened or written, the entry goes to PHP's
 * error_log() instead, and the first such failure of a logger is announced
 * there once; log() never throws for an I/O problem. New directories get
 * $dirMode and new files $fileMode, applied with chmod() because the process
 * umask would otherwise reduce them.
 *
 * @since 1.0.0
 */
final class FileLogger extends AbstractLogger
{
    private const LEVEL_ALIASES = [
        'warn' => LogLevel::WARNING,
        'err' => LogLevel::ERROR,
        'crit' => LogLevel::CRITICAL,
        'emerg' => LogLevel::EMERGENCY,
    ];

    /** Context keys containing one of these (case-insensitive) are redacted. */
    private const SECRET_KEY_FRAGMENTS = [
        'password', 'passwd', 'secret', 'token', 'authorization', 'cookie',
        'api_key', 'apikey', 'pepper', 'private_key', 'credential',
    ];

    private const MAX_PREVIOUS_EXCEPTIONS = 5;

    private string $dir;
    private string $channel;
    private string $minLevel;
    private ClockInterface $clock;
    private bool $fallbackAnnounced = false;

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

    /**
     * @param string $minLevel A PSR-3 level, case-insensitive; warn, err, crit and emerg are accepted as aliases.
     * @param int $fileMode Permissions for new log files.
     * @param int $dirMode Permissions for a log directory this logger creates.
     * @throws InvalidArgumentException When $minLevel is not a recognized level.
     *
     * @since 1.0.0 The $fileMode and $dirMode parameters, and validation of $minLevel.
     */
    public function __construct(
        string $directory,
        string $channel = 'app',
        string $minLevel = LogLevel::DEBUG,
        ?ClockInterface $clock = null,
        private readonly int $fileMode = 0660,
        private readonly int $dirMode = 0770,
    ) {
        $level = strtolower(trim($minLevel));
        $level = self::LEVEL_ALIASES[$level] ?? $level;
        if (!isset($this->order[$level])) {
            throw new InvalidArgumentException("Unrecognized minimum log level: {$minLevel}");
        }

        $this->dir = rtrim($directory, DIRECTORY_SEPARATOR);
        $this->channel = $channel;
        $this->minLevel = $level;
        $this->clock = $clock ?? new SystemClock();
        $this->ensureDirectory();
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

        $context = self::redact($context);
        $date = $this->clock->now();

        $entry = sprintf(
            '[%s] %s.%s: %s %s',
            $date->format('Y-m-d H:i:s'),
            $this->channel,
            strtoupper($level),
            $this->interpolate($message, $context),
            $this->formatExtras($context)
        );
        foreach ($this->exceptionLines($context['exception'] ?? null) as $line) {
            $entry .= "\n  " . $line;
        }

        $this->write($this->dir . DIRECTORY_SEPARATOR . $this->channel . '-' . $date->format('Y-m-d') . '.log', $entry);
    }

    private function write(string $file, string $entry): void
    {
        $this->ensureDirectory();
        $isNew = !is_file($file);
        $handle = @fopen($file, 'ab');
        if ($handle === false) {
            $this->fallback($entry);

            return;
        }
        if ($isNew) {
            @chmod($file, $this->fileMode);
        }

        @flock($handle, LOCK_EX);
        $written = @fwrite($handle, $entry . "\n");
        @flock($handle, LOCK_UN);
        @fclose($handle);

        if ($written !== strlen($entry) + 1) {
            $this->fallback($entry);
        }
    }

    private function fallback(string $entry): void
    {
        if (!$this->fallbackAnnounced) {
            $this->fallbackAnnounced = true;
            error_log("FileLogger cannot write to {$this->dir}; using the PHP error log");
        }
        error_log($entry);
    }

    private function ensureDirectory(): void
    {
        if (is_dir($this->dir)) {
            return;
        }
        if (@mkdir($this->dir, $this->dirMode, true)) {
            @chmod($this->dir, $this->dirMode);
        }
    }

    /** @param array<string, mixed> $context */
    private function formatExtras(array $context): string
    {
        // The exception is written as continuation lines below the entry.
        unset($context['exception']);
        if (!$context) {
            return '';
        }

        return json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?: '';
    }

    /**
     * The continuation lines for a context exception: a \Throwable, or the
     * array with type, code, file, line and trace keys that Spider's error
     * handlers and error reporter pass.
     *
     * @return list<string>
     */
    private function exceptionLines(mixed $exception): array
    {
        $blocks = [];
        if ($exception instanceof \Throwable) {
            $current = $exception;
            for ($depth = 0; $current !== null && $depth <= self::MAX_PREVIOUS_EXCEPTIONS; $depth++) {
                $blocks[] = sprintf(
                    '%s: %s(%s): %s at %s:%d',
                    $depth === 0 ? 'exception' : 'previous',
                    $current::class,
                    (string)$current->getCode(),
                    $current->getMessage(),
                    $current->getFile(),
                    $current->getLine(),
                );
                $blocks[] = $current->getTraceAsString();
                $current = $current->getPrevious();
            }
        } elseif (is_array($exception) && isset($exception['type'])) {
            $blocks[] = sprintf(
                'exception: %s(%s)%s at %s:%s',
                $this->stringify($exception['type']),
                $this->stringify($exception['code'] ?? 0),
                isset($exception['message']) ? ': ' . $this->stringify($exception['message']) : '',
                $this->stringify($exception['file'] ?? '?'),
                $this->stringify($exception['line'] ?? '?'),
            );
            if (isset($exception['trace'])) {
                $blocks[] = $this->stringify($exception['trace']);
            }
        }

        $lines = [];
        foreach ($blocks as $block) {
            foreach (explode("\n", $block) as $line) {
                $lines[] = $this->escapeControlCharacters($line);
            }
        }

        return $lines;
    }

    /**
     * @param array<array-key, mixed> $values
     * @return array<array-key, mixed>
     */
    private static function redact(array $values, bool $topLevel = true): array
    {
        foreach ($values as $key => $value) {
            if ($topLevel && $key === 'exception') {
                continue;
            }
            if (is_string($key) && self::isSecretKey($key)) {
                $values[$key] = '[redacted]';
            } elseif (is_array($value)) {
                $values[$key] = self::redact($value, false);
            }
        }

        return $values;
    }

    private static function isSecretKey(string $key): bool
    {
        $key = strtolower($key);
        foreach (self::SECRET_KEY_FRAGMENTS as $fragment) {
            if (str_contains($key, $fragment)) {
                return true;
            }
        }

        return false;
    }
}
