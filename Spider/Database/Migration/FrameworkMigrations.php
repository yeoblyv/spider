<?php

declare(strict_types=1);

namespace Spider\Database\Migration;

/**
 * The framework migration directories applied by the application's CLI.
 *
 * @since 1.0.0
 */
final class FrameworkMigrations
{
    /**
     * @return list<string>
     * @since 1.0.0
     */
    public static function paths(): array
    {
        $file = (new \ReflectionClass(self::class))->getFileName();
        if ($file === false) {
            throw new \RuntimeException('Cannot locate the framework migration registry.');
        }
        $root = dirname($file, 3);

        return [
            $root . '/Security/Token/Migrations',
            $root . '/Security/Auth/Throttle/Migrations',
            $root . '/Http/RateLimit/Migrations',
            $root . '/Queue/Migrations',
            $root . '/Compliance/Consent/Migrations',
        ];
    }
}
