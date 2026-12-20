<?php

declare(strict_types=1);

namespace Tests\Functional;

use PHPUnit\Framework\TestCase;
use Spider\Cache\FileCache;
use Spider\Clock\SystemClock;
use Spider\Config\ConfigCache;
use Spider\Container\AutowiringCache;
use Spider\Routing\RouteCache;
use Tests\Fixtures\Database\TestDatabase;
use Tests\Functional\Support\BuiltInServer;
use Tests\Functional\Support\SkeletonApp;

/**
 * Base class for black-box tests of the application skeleton: its front
 * controller under PHP's built-in server and its bin/spider console, with
 * the real container wiring and middleware arrays.
 *
 * For each test class it refuses to start over a warm route, config or
 * container cache, which would make the tests run against stale routes or
 * wiring; installs the skeleton's autoload shim; starts at most one server,
 * on first use; and afterwards removes the shim, the log files and the
 * empty Private/ directories the class created.
 */
abstract class FunctionalTestCase extends TestCase
{
    private static ?BuiltInServer $server = null;
    private static bool $shimCreated = false;
    /** @var list<string> */
    private static array $logsBefore = [];
    /** @var list<string> */
    private static array $directoriesBefore = [];

    public static function setUpBeforeClass(): void
    {
        $warm = self::warmCaches();
        if ($warm !== []) {
            self::fail(sprintf(
                'skeleton/spider-app/Private/Cache holds a warm cache (%s), so these tests would run against stale routes, config or wiring. Clear it in skeleton/spider-app: php bin/spider %s:clear',
                implode(', ', $warm),
                implode(':clear; php bin/spider ', $warm),
            ));
        }

        self::$logsBefore = self::logFiles();
        self::$directoriesBefore = array_values(array_filter([self::logDirectory(), self::cacheDirectory()], 'is_dir'));
        self::$shimCreated = SkeletonApp::installAutoloadShim();
    }

    public static function tearDownAfterClass(): void
    {
        self::$server?->stop();
        self::$server = null;

        foreach (array_diff(self::logFiles(), self::$logsBefore) as $file) {
            @unlink($file);
        }
        foreach ([self::logDirectory(), self::cacheDirectory()] as $directory) {
            if (!in_array($directory, self::$directoriesBefore, true) && is_dir($directory) && count(scandir($directory) ?: []) === 2) {
                @rmdir($directory);
            }
        }

        if (self::$shimCreated) {
            SkeletonApp::removeAutoloadShim();
            self::$shimCreated = false;
        }
    }

    /**
     * Environment overrides for the class's server, on top of
     * {@see SkeletonApp::environment()}.
     *
     * @return array<string, string>
     */
    protected static function serverEnvironment(): array
    {
        return [];
    }

    /** The class's server, started on first use and stopped after the last test. */
    protected static function server(): BuiltInServer
    {
        if (self::$server === null) {
            $server = new BuiltInServer(SkeletonApp::root(), static::serverEnvironment());
            $server->start();
            self::$server = $server;
        }

        return self::$server;
    }

    /**
     * Runs bin/spider in the skeleton with $env on top of
     * {@see SkeletonApp::environment()}.
     *
     * @param list<string> $arguments
     * @param array<string, string> $env
     * @return array{0: int, 1: string, 2: string} [exit code, stdout, stderr]
     */
    protected static function console(array $arguments, array $env = []): array
    {
        $process = proc_open(
            [PHP_BINARY, 'bin/spider', ...$arguments],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            SkeletonApp::root(),
            SkeletonApp::environment($env),
        );
        if (!is_resource($process)) {
            throw new \RuntimeException('Could not run bin/spider.');
        }
        $stdout = (string) stream_get_contents($pipes[1]);
        $stderr = (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        return [proc_close($process), $stdout, $stderr];
    }

    /**
     * Database variables that point the skeleton at the MySQL test schema,
     * after dropping every table in it. Skips the test when no MySQL server
     * is configured.
     *
     * @return array<string, string>
     */
    protected static function mysqlEnvironment(): array
    {
        if (!TestDatabase::mysqlConfigured()) {
            self::markTestSkipped('SPIDER_TEST_MYSQL_HOST is not set; this test needs a MySQL server (see tests/Fixtures/Database/TestDatabase.php).');
        }
        TestDatabase::create();

        return [
            'DB_HOST' => (string) getenv('SPIDER_TEST_MYSQL_HOST'),
            'DB_PORT' => (string) (getenv('SPIDER_TEST_MYSQL_PORT') ?: '3306'),
            'DB_NAME' => (string) (getenv('SPIDER_TEST_MYSQL_DATABASE') ?: 'spider_test'),
            'DB_USER' => (string) (getenv('SPIDER_TEST_MYSQL_USER') ?: 'root'),
            'DB_PASS' => (string) getenv('SPIDER_TEST_MYSQL_PASSWORD'),
        ];
    }

    /**
     * The skeleton caches that are warm, by console prefix: route, config
     * and container.
     *
     * @return list<string>
     */
    protected static function warmCaches(): array
    {
        if (!is_dir(self::cacheDirectory())) {
            return [];
        }
        $cache = new FileCache(self::cacheDirectory(), new SystemClock());

        return array_keys(array_filter([
            'route' => (new RouteCache($cache))->has(),
            'config' => (new ConfigCache($cache))->has(),
            'container' => (new AutowiringCache($cache))->has(),
        ]));
    }

    protected static function cacheDirectory(): string
    {
        return SkeletonApp::root() . DIRECTORY_SEPARATOR . 'Private' . DIRECTORY_SEPARATOR . 'Cache';
    }

    /**
     * The headers SecurityHeadersMiddleware adds to every answer of both
     * pipelines.
     *
     * @param array<string, string> $headers
     */
    protected static function assertBaselineSecurityHeaders(array $headers): void
    {
        self::assertSame('nosniff', $headers['x-content-type-options'] ?? '');
        self::assertSame('SAMEORIGIN', $headers['x-frame-options'] ?? '');
        self::assertSame('strict-origin-when-cross-origin', $headers['referrer-policy'] ?? '');
    }

    /**
     * Asserts that a response body shows nothing of the server: no PHP
     * error or stack trace, no SQL error and no absolute path.
     */
    protected static function assertNoInternals(string $body): void
    {
        foreach (['Fatal error', 'Uncaught', 'Stack trace', 'SQLSTATE', 'PDOException'] as $marker) {
            self::assertStringNotContainsString($marker, $body, "The response shows \"{$marker}\".");
        }

        $root = dirname(__DIR__, 2);
        foreach (array_unique(array_filter([$root, realpath($root), str_replace('\\', '/', $root)])) as $path) {
            self::assertStringNotContainsString($path, $body, 'The response shows an absolute path.');
        }
    }

    private static function logDirectory(): string
    {
        return SkeletonApp::root() . DIRECTORY_SEPARATOR . 'Private' . DIRECTORY_SEPARATOR . 'Logs';
    }

    /** @return list<string> */
    private static function logFiles(): array
    {
        return glob(self::logDirectory() . DIRECTORY_SEPARATOR . '*.log') ?: [];
    }
}
