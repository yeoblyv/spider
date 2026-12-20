<?php

declare(strict_types=1);

namespace Spider\Log;

/**
 * Base for Spider's PSR-3 loggers.
 *
 * The eight level-shortcut methods (`emergency()` … `debug()`) come from
 * {@see \Psr\Log\AbstractLogger} via {@see \Psr\Log\LoggerTrait}; this class
 * adds the message-interpolation and context-stringification helpers every
 * concrete logger needs, so they are written once.
 */
abstract class AbstractLogger extends \Psr\Log\AbstractLogger
{
    /**
     * Interpolate PSR-3 style {placeholders} from the context array, then
     * escape control characters in the result.
     *
     * @param string|\Stringable    $message
     * @param array<string, mixed> $context
     */
    protected function interpolate($message, array $context): string
    {
        $msg = $this->stringify($message);
        if (!$context) {
            return $this->escapeControlCharacters($msg);
        }

        $replace = [];
        foreach ($context as $key => $val) {
            $replace['{' . $key . '}'] = $this->stringify($val);
        }
        return $this->escapeControlCharacters(strtr($msg, $replace));
    }

    /**
     * Escape line breaks and other C0 control characters (tab excepted), so
     * that a logged value can never start a log line of its own: CR and LF
     * become the two characters \r and \n, others become \xNN.
     */
    protected function escapeControlCharacters(string $text): string
    {
        return preg_replace_callback(
            '/[\x00-\x08\x0A-\x1F]/',
            static fn (array $m): string => match ($m[0]) {
                "\r" => '\r',
                "\n" => '\n',
                default => sprintf('\x%02X', ord($m[0])),
            },
            $text
        ) ?? $text;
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
