<?php

declare(strict_types=1);

namespace Spider\Log;

abstract class AbstractLogger implements LoggerInterface
{
    /** @param array<string, mixed> $context */
    public function emergency($message, array $context = []): void
    {
        $this->log(LogLevel::EMERGENCY, $message, $context);
    }
    /** @param array<string, mixed> $context */
    public function alert($message, array $context = []): void
    {
        $this->log(LogLevel::ALERT, $message, $context);
    }
    /** @param array<string, mixed> $context */
    public function critical($message, array $context = []): void
    {
        $this->log(LogLevel::CRITICAL, $message, $context);
    }
    /** @param array<string, mixed> $context */
    public function error($message, array $context = []): void
    {
        $this->log(LogLevel::ERROR, $message, $context);
    }
    /** @param array<string, mixed> $context */
    public function warning($message, array $context = []): void
    {
        $this->log(LogLevel::WARNING, $message, $context);
    }
    /** @param array<string, mixed> $context */
    public function notice($message, array $context = []): void
    {
        $this->log(LogLevel::NOTICE, $message, $context);
    }
    /** @param array<string, mixed> $context */
    public function info($message, array $context = []): void
    {
        $this->log(LogLevel::INFO, $message, $context);
    }
    /** @param array<string, mixed> $context */
    public function debug($message, array $context = []): void
    {
        $this->log(LogLevel::DEBUG, $message, $context);
    }

    /**
     * Interpolate PSR-3 style {placeholders} from the context array.
     *
     * @param string|\Stringable    $message
     * @param array<string, mixed> $context
     */
    protected function interpolate($message, array $context): string
    {
        $msg = $this->stringify($message);
        if (!$context) {
            return $msg;
        }

        $replace = [];
        foreach ($context as $key => $val) {
            $replace['{' . $key . '}'] = $this->stringify($val);
        }
        return strtr($msg, $replace);
    }

    /** Coerce an arbitrary value to a log-safe string. */
    protected function stringify(mixed $value): string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format(\DateTimeInterface::ATOM);
        }
        if (is_object($value) && method_exists($value, '__toString')) {
            return (string)$value;
        }
        if ($value === null || is_scalar($value)) {
            return (string)$value;
        }
        return json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '';
    }
}
