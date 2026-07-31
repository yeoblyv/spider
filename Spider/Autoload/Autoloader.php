<?php

declare(strict_types=1);

namespace Spider\Autoload;

/**
 * PSR-4 compliant autoloader supporting multiple base directories per prefix,
 * including an empty prefix used as a catch-all (e.g. for plugins).
 */
final class Autoloader implements AutoloaderInterface
{
    /**
     * @var array<string, string[]> Namespace prefix ('App\\' or '') mapped to
     *      the base directories searched for its classes.
     */
    private $prefixes = [];

    public function register()
    {
        spl_autoload_register([$this, 'loadClass']);
    }

    /**
     * @param string $prefix  Namespace prefix, with or without a trailing '\'.
     * @param string $baseDir Absolute base directory for the prefix.
     */
    public function addNamespace($prefix, $baseDir)
    {
        $normalizedPrefix = $prefix === ''
            ? ''
            : trim($prefix, '\\') . '\\';

        $normalizedBaseDir = rtrim($baseDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

        if (!isset($this->prefixes[$normalizedPrefix])) {
            $this->prefixes[$normalizedPrefix] = [];
        }

        $this->prefixes[$normalizedPrefix][] = $normalizedBaseDir;
    }

    /**
     * @param string $class Fully-qualified class name, e.g. 'App\Service\Mailer'.
     */
    public function loadClass($class)
    {
        foreach ($this->prefixes as $prefix => $baseDirs) {
            if ($prefix !== '') {
                if (strpos($class, $prefix) !== 0) {
                    continue;
                }
                $relativeClass = substr($class, strlen($prefix));
            } else {
                $relativeClass = $class;
            }

            $relativePath = str_replace('\\', DIRECTORY_SEPARATOR, $relativeClass) . '.php';

            foreach ($baseDirs as $baseDir) {
                $file = $baseDir . $relativePath;
                if (file_exists($file)) {
                    require $file;
                    return;
                }
            }
        }
    }
}
