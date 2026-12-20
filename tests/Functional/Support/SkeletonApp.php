<?php

declare(strict_types=1);

namespace Tests\Functional\Support;

use Composer\Autoload\ClassLoader;

/**
 * Locates the in-repository application skeleton and lets functional tests
 * run it against the framework working tree. The skeleton's entry points
 * require their own vendor/autoload.php; in this repository that file is a
 * temporary shim that loads the framework's autoloader, which also maps App\
 * to the skeleton (autoload-dev).
 */
final class SkeletonApp
{
    private const SHIM_MARKER = '// spider-functional-test-autoload-shim';

    public static function root(): string
    {
        return dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'skeleton' . DIRECTORY_SEPARATOR . 'spider-app';
    }

    /**
     * Create the autoload shim unless one exists. Returns whether this call
     * created it, so the caller removes only what it created.
     *
     * @throws \RuntimeException When the skeleton has a real vendor/ directory installed.
     */
    public static function installAutoloadShim(): bool
    {
        $vendor = self::root() . DIRECTORY_SEPARATOR . 'vendor';
        $autoload = $vendor . DIRECTORY_SEPARATOR . 'autoload.php';
        if (is_file($autoload)) {
            if (str_contains((string) file_get_contents($autoload), self::SHIM_MARKER)) {
                return false;
            }

            throw new \RuntimeException('skeleton/spider-app/vendor is a real install; remove it so functional tests run against the working tree.');
        }

        $library = dirname((string) (new \ReflectionClass(ClassLoader::class))->getFileName(), 2) . DIRECTORY_SEPARATOR . 'autoload.php';
        if (!is_dir($vendor)) {
            mkdir($vendor);
        }
        file_put_contents($autoload, "<?php\n\n" . self::SHIM_MARKER . "\nreturn require " . var_export($library, true) . ";\n");

        return true;
    }

    public static function removeAutoloadShim(): void
    {
        $vendor = self::root() . DIRECTORY_SEPARATOR . 'vendor';
        $autoload = $vendor . DIRECTORY_SEPARATOR . 'autoload.php';
        if (is_file($autoload) && str_contains((string) file_get_contents($autoload), self::SHIM_MARKER)) {
            unlink($autoload);
            @rmdir($vendor);
        }
    }
}
