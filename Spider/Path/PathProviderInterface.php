<?php

declare(strict_types=1);

namespace Spider\Path;

/**
 * Registry of named base directories used across the application.
 */
interface PathProviderInterface
{
    /**
     * @param string $key  Path identifier, e.g. 'config', 'plugins'.
     * @param string $path Absolute directory path.
     */
    public function setBasePath(string $key, string $path): void;

    /** @throws \InvalidArgumentException When the key is not registered. */
    public function getBasePath(string $key): string;

    /**
     * Build a full path to a file inside a registered base directory.
     *
     * @param string $fileName Relative path or file name.
     * @throws \InvalidArgumentException When the key is not registered.
     */
    public function getFilePath(string $key, string $fileName): string;
}
