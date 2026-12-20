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
     * The environment for a process of the skeleton: the current one, kept
     * whole so Windows keeps SystemRoot and Winsock works, then every
     * variable the skeleton reads pinned to a valid value that needs no
     * outside service, then $overrides.
     *
     * The skeleton's .env loader never replaces a variable that is already
     * set, so the pins also keep a developer's .env out of the tests. An
     * empty value switches an optional service off. A child process on
     * Windows does not receive an empty variable, so there a .env could
     * still fill one; CI has no .env.
     *
     * @param array<string, string> $overrides
     * @return array<string, string>
     */
    public static function environment(array $overrides = []): array
    {
        return array_merge(getenv(), [
            'APP_ENV' => 'prod',
            'APP_DEBUG' => 'false',
            // An obviously fake key, built at runtime so no key literal is committed.
            'APP_KEY' => base64_encode(str_repeat('k', 32)),
            'APP_PREVIOUS_KEYS' => '',
            'LOG_LEVEL' => 'warning',
            'TRUSTED_PROXIES' => '',
            // An unused port, so any database access fails at once and loudly.
            'DB_HOST' => '127.0.0.1',
            'DB_PORT' => (string) BuiltInServer::freePort(),
            'DB_NAME' => 'spider',
            'DB_USER' => 'spider',
            'DB_PASS' => '',
            'DB_SOCKET' => '',
            'DB_SSL_CA' => '',
            'DB_SSL_VERIFY' => '',
            'DB_PERSISTENT' => '',
            'API_CORS_ORIGINS' => '',
            'MAIL_HOST' => '',
            'S3_BUCKET' => '',
            'OTEL_EXPORTER_OTLP_ENDPOINT' => '',
            'ALERT_WEBHOOK_URL' => '',
        ], $overrides);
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
