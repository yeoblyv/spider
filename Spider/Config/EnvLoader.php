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
     * inject variables another way (containers, CI) are unaffected.
     *
     * @param string $filePath Absolute path to the `.env` file.
     */
    public static function load(string $filePath): void
    {
        if (!is_readable($filePath)) {
            return;
        }

        $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') {
                continue;
            }

            $parts = explode('=', $line, 2);
            if (count($parts) !== 2) {
                continue;
            }

            $name = trim($parts[0]);
            $value = trim(trim($parts[1]), "\"'");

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
}
