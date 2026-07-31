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
