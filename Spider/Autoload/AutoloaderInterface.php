<?php

declare(strict_types=1);

namespace Spider\Autoload;

/**
 * Interface for a PSR-4 compliant autoloader.
 */
interface AutoloaderInterface
{
    /**
     * Registers this autoloader with SPL.
     *
     * @return void
     */
    public function register();

    /**
     * Adds a base directory for a namespace prefix.
     *
     * @param string $prefix  The namespace prefix (with trailing backslashes)
     * @param string $baseDir The base directory for the namespace prefix
     * @return void
     */
    public function addNamespace($prefix, $baseDir);

    /**
     * Loads the given class or interface.
     *
     * @param string $class Fully-qualified class name
     * @return void
     */
    public function loadClass($class);
}
