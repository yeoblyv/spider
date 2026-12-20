<?php

declare(strict_types=1);

namespace Spider\Database\Migration;

/**
 * Describes a migration failure or an unavailable migration lock.
 *
 * @since 1.0.0
 */
final class MigrationException extends \RuntimeException
{
    /**
     * Create a migration exception.
     *
     * @since 1.0.0
     */
    public function __construct(
        string $message,
        private readonly ?string $migrationVersion = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    /**
     * Create an exception for a migration that failed while running.
     *
     * @since 1.0.0
     */
    public static function failed(string $version, string $direction, \Throwable $previous): self
    {
        return new self(
            sprintf('Migration "%s" failed during %s(): %s', $version, $direction, $previous->getMessage()),
            $version,
            $previous,
        );
    }

    /**
     * Create an exception for a lock held by another migration run.
     *
     * @since 1.0.0
     */
    public static function locked(): self
    {
        return new self('Another migration run holds the migration lock.');
    }

    /**
     * Create an exception for a lock that could not be acquired.
     *
     * @since 1.0.0
     */
    public static function lockUnavailable(): self
    {
        return new self('Could not acquire the migration lock.');
    }

    /**
     * Create an exception for a version whose migration file is missing.
     *
     * @since 1.0.0
     */
    public static function missingFile(string $version): self
    {
        return new self(
            sprintf('Cannot roll back an applied migration no longer present on disk: "%s"', $version),
            $version,
        );
    }

    /**
     * Return the migration version associated with this exception, if any.
     *
     * @since 1.0.0
     */
    public function version(): ?string
    {
        return $this->migrationVersion;
    }
}
