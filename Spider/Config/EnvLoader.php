<?php

declare(strict_types=1);

namespace Spider\Config;

/**
 * Minimal `.env` file loader: populates the process environment from
 * `KEY=VALUE` lines without overriding a variable the host environment
 * already defines.
 *
 * This is intentionally small and dependency-free. It exists to get secrets
 * out of versioned configuration before Composer is introduced; a
 * dependency-managed loader may replace it once the package layer lands.
 */
final class EnvLoader
{
    /**
     * Parse a `.env` file and expose its variables via `getenv()`/`$_ENV`.
     *
     * Silently does nothing if the file is missing, so environments that
     * inject variables another way (containers, CI) are unaffected. A UTF-8
     * byte order mark is ignored.
     *
     * @param string $filePath Absolute path to the `.env` file.
     * @throws InvalidConfigurationException When the file is not UTF-8 (a UTF-16 byte order mark or a NUL byte).
     */
    public static function load(string $filePath): void
    {
        if (!is_readable($filePath)) {
            return;
        }

        $contents = (string)file_get_contents($filePath);
        if (str_starts_with($contents, "\xFF\xFE") || str_starts_with($contents, "\xFE\xFF") || str_contains($contents, "\0")) {
            throw new InvalidConfigurationException('.env must be saved as UTF-8.');
        }
        if (str_starts_with($contents, "\xEF\xBB\xBF")) {
            $contents = substr($contents, 3);
        }

        foreach (preg_split('/\r\n|\n|\r/', $contents) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') {
                continue;
            }

            $parts = explode('=', $line, 2);
            if (count($parts) !== 2) {
                continue;
            }

            $name = trim($parts[0]);
            $value = self::parseValue($parts[1]);

            // A variable already present in the host environment wins, so
            // deployment platforms (containers, CI secrets) always override
            // a checked-in .env without special-casing here.
            if ($name === '' || getenv($name) !== false) {
                continue;
            }

            putenv("{$name}={$value}");
            $_ENV[$name] = $value;
        }
    }

    /**
     * Read an environment variable, falling back to a default when unset.
     *
     * @param  string $name    Variable name.
     * @param  mixed  $default Value returned when the variable is not set.
     * @return mixed
     */
    public static function get(string $name, $default = null)
    {
        $value = getenv($name);
        return $value === false ? $default : $value;
    }

    /**
     * Extracts the value half of a `KEY=VALUE` line.
     *
     * A value starting with a matching pair of `"` or `'` is taken verbatim
     * between those quotes - anything after the closing quote, including a
     * `#`, is ignored. An unquoted value ends at the first `#` that opens
     * the line or follows whitespace, so `debug   # trailing note` yields
     * `debug` while `a#b` is left intact, since that `#` is not a comment
     * marker in the KEY=VALUE convention this loader follows.
     *
     * @param  string $raw Everything after the first `=` on the line.
     * @return string
     */
    private static function parseValue(string $raw): string
    {
        $value = trim($raw);

        if ($value !== '' && ($value[0] === '"' || $value[0] === "'")) {
            $quote = $value[0];
            $closing = strpos($value, $quote, 1);
            return $closing !== false ? substr($value, 1, $closing - 1) : trim($value, $quote);
        }

        return self::stripInlineComment($value);
    }

    /**
     * Truncates an unquoted value at the start of a trailing comment.
     *
     * @param  string $value Trimmed, unquoted value.
     * @return string
     */
    private static function stripInlineComment(string $value): string
    {
        for ($i = 0, $length = strlen($value); $i < $length; $i++) {
            if ($value[$i] !== '#') {
                continue;
            }
            if ($i === 0 || $value[$i - 1] === ' ' || $value[$i - 1] === "\t") {
                return rtrim(substr($value, 0, $i));
            }
        }

        return $value;
    }
}
