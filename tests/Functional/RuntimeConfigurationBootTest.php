<?php

declare(strict_types=1);

namespace Tests\Functional;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Functional\Support\SkeletonApp;

/**
 * The console and the front controller refuse to start with an invalid
 * APP_ENV, APP_DEBUG or LOG_LEVEL. The console names the variable and the
 * accepted values on STDERR and exits 1; the front controller answers a
 * generic 500. Neither shows the received value, a path or a trace.
 *
 * Invalid values are explicit rather than unset: a child process on Windows
 * cannot receive an empty variable, so a developer's .env would fill it.
 */
final class RuntimeConfigurationBootTest extends TestCase
{
    private static bool $shimCreated = false;

    public static function setUpBeforeClass(): void
    {
        self::$shimCreated = SkeletonApp::installAutoloadShim();
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$shimCreated) {
            SkeletonApp::removeAutoloadShim();
        }
    }

    /** @return iterable<string, array{array<string, string>, string, string}> */
    public static function invalidEnvironments(): iterable
    {
        yield 'unknown APP_ENV' => [['APP_ENV' => 'staging'], 'APP_ENV', 'staging'];
        yield 'long APP_ENV name' => [['APP_ENV' => 'production'], 'APP_ENV', 'production'];
        yield 'debug in production' => [['APP_ENV' => 'prod', 'APP_DEBUG' => 'true'], 'APP_DEBUG', 'true'];
        yield 'unknown APP_DEBUG' => [['APP_ENV' => 'dev', 'APP_DEBUG' => 'maybe'], 'APP_DEBUG', 'maybe'];
        yield 'unknown LOG_LEVEL' => [['APP_ENV' => 'prod', 'LOG_LEVEL' => 'verbose'], 'LOG_LEVEL', 'verbose'];
        yield 'invalid TRUSTED_PROXIES' => [['APP_ENV' => 'prod', 'TRUSTED_PROXIES' => '10.0.0.1, not-an-ip'], 'TRUSTED_PROXIES', 'not-an-ip'];
        yield 'APP_KEY not base64' => [['APP_ENV' => 'prod', 'APP_KEY' => 'not base64 at all!'], 'APP_KEY', 'not base64'];
        yield 'APP_KEY of 16 bytes' => [['APP_ENV' => 'prod', 'APP_KEY' => base64_encode(str_repeat('s', 16))], 'APP_KEY', base64_encode(str_repeat('s', 16))];
    }

    /** @param array<string, string> $env */
    #[DataProvider('invalidEnvironments')]
    public function test_the_console_refuses_to_start(array $env, string $variable, string $received): void
    {
        [$exitCode, $stdout, $stderr] = self::runScript(['bin/spider'], $env);

        self::assertSame(1, $exitCode);
        self::assertStringStartsWith('Configuration error: ' . $variable, $stderr);
        self::assertStringNotContainsString($received, substr($stderr, strlen('Configuration error: ' . $variable)));
        self::assertStringNotContainsString('Stack trace', $stdout . $stderr);
    }

    /** @param array<string, string> $env */
    #[DataProvider('invalidEnvironments')]
    public function test_the_front_controller_answers_a_generic_500(array $env, string $variable, string $received): void
    {
        [, $stdout] = self::runScript(['Public/index.php'], $env + ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/api/v1/health']);

        self::assertSame('500 Internal Server Error', $stdout);
    }

    public function test_a_valid_environment_starts(): void
    {
        [$exitCode, $stdout] = self::runScript(['bin/spider'], ['APP_ENV' => 'prod', 'LOG_LEVEL' => 'WARN']);
        self::assertSame(0, $exitCode);
        self::assertStringContainsString('migrate', $stdout);

        [, $body] = self::runScript(['Public/index.php'], ['APP_ENV' => 'prod', 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/api/v1/health']);
        self::assertSame('ok', json_decode($body, true)['status'] ?? null);
    }

    /**
     * Runs a PHP script of the skeleton with $env on top of the current
     * environment. APP_DEBUG and LOG_LEVEL default to valid values, so a
     * developer's own settings never decide the outcome.
     *
     * @param list<string> $command
     * @param array<string, string> $env
     * @return array{0: int, 1: string, 2: string}
     */
    private static function runScript(array $command, array $env): array
    {
        $env += [
            'APP_DEBUG' => 'false',
            'LOG_LEVEL' => 'warning',
            'APP_KEY' => base64_encode(str_repeat('k', 32)),
            'DB_HOST' => '127.0.0.1',
            'DB_PORT' => '1',
            'DB_PASS' => '',
        ];
        $errorLog = (string) tempnam(sys_get_temp_dir(), 'spider-boot-');
        $process = proc_open(
            [PHP_BINARY, '-d', 'error_log=' . $errorLog, ...$command],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            SkeletonApp::root(),
            array_merge(getenv(), $env),
        );
        self::assertIsResource($process);
        $stdout = (string) stream_get_contents($pipes[1]);
        $stderr = (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);
        @unlink($errorLog);

        return [$exitCode, $stdout, $stderr];
    }
}
