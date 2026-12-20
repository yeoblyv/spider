<?php

declare(strict_types=1);

namespace Spider\Database\MySQL;

/**
 * Removes data values from MySQL driver error messages before they are
 * logged. A message such as "Duplicate entry 'alice@example.com' for key
 * 'users.email'" echoes the offending value, and the driver does not escape
 * quotes inside it, so the boundaries of a single literal cannot be trusted.
 * Everything from the first single quote to the last one is therefore
 * replaced with one '?'.
 *
 * @internal
 */
final class ErrorMessageRedactor
{
    public static function redact(string $message): string
    {
        $first = strpos($message, "'");
        $last = strrpos($message, "'");
        if ($first === false || $last === false || $first === $last) {
            // A single quote cannot delimit a literal, but what follows it may still be a value.
            return $first === false ? $message : substr($message, 0, $first) . "'?";
        }

        return substr($message, 0, $first) . "'?'" . substr($message, $last + 1);
    }
}
