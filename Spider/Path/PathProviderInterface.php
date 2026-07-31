<?php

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
    public function setBasePath($key, $path);

    /**
     * @return string
     * @throws \InvalidArgumentException When the key is not registered.
     */
    public function getBasePath($key);

    /**
     * Build a full path to a file inside a registered base directory.
     *
     * @param string $fileName Relative path or file name.
     * @return string
     * @throws \InvalidArgumentException When the key is not registered.
     */
    public function getFilePath($key, $fileName);
}
