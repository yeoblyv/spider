<?php

declare(strict_types=1);

namespace Tests\Integration\Console;

use PHPUnit\Framework\TestCase;
use Spider\Database\DatabaseInterface;
use Tests\Fixtures\Database\TestDatabase;

final class MigrationCliTest extends TestCase
{
    private string $app;
    private ?DatabaseInterface $database = null;

    protected function setUp(): void
    {
        $root = dirname(__DIR__, 3);
        $this->app = sys_get_temp_dir() . '/spider-migration-cli-' . bin2hex(random_bytes(6));
        self::copyDirectory($root . '/skeleton/spider-app', $this->app);
        mkdir($this->app . '/vendor', 0755, true);
        file_put_contents(
            $this->app . '/vendor/autoload.php',
            "<?php\nrequire " . var_export($root . '/vendor/autoload.php', true) . ";\n"
        );

        if (TestDatabase::mysqlConfigured()) {
            $this->database = TestDatabase::create();
        }
    }

    protected function tearDown(): void
    {
        if ($this->database !== null) {
            TestDatabase::release($this->database);
        }

        self::removeDirectory($this->app);
    }

    public function test_help_lists_migration_commands_without_a_database(): void
    {
        [$exit, $stdout, $stderr] = $this->runCommand([], [
            'DB_HOST' => '127.0.0.1',
            'DB_PORT' => '1',
            'DB_NAME' => 'spider_missing',
            'DB_USER' => 'root',
            'DB_PASS' => '',
        ]);

        self::assertSame(0, $exit);
        self::assertSame('', $stderr);
        foreach (['migrate', 'migrate:rollback', 'migrate:status', 'db:seed'] as $command) {
            self::assertStringContainsString($command, $stdout);
        }
    }

    public function test_migration_commands_manage_a_clean_mysql_schema(): void
    {
        $this->requireMysql();
        $environment = $this->mysqlEnvironment();
        $versions = [
            '2026_07_31_000000_create_tokens_table',
            '2026_07_31_000001_create_login_throttle_table',
            '2026_08_01_000000_create_rate_limits_table',
            '2026_08_02_000000_create_queue_jobs_table',
            '2026_08_02_000001_create_queue_dead_letters_table',
            '2026_08_02_000002_create_consent_log_table',
            // The sample application's own migration, applied last.
            '2026_12_20_000000_create_articles_table',
        ];

        [$exit, $stdout, $stderr] = $this->runCommand(['migrate'], $environment);
        self::assertSame(0, $exit);
        self::assertSame('', $stderr);
        foreach ($versions as $version) {
            self::assertStringContainsString('Applied: ' . $version, $stdout);
        }

        [$exit, $stdout, $stderr] = $this->runCommand(['migrate'], $environment);
        self::assertSame(0, $exit);
        self::assertSame('Nothing to migrate.' . PHP_EOL, $stdout);
        self::assertSame('', $stderr);

        [$exit, $stdout, $stderr] = $this->runCommand(['migrate:status'], $environment);
        self::assertSame(0, $exit);
        self::assertSame('', $stderr);
        foreach ($versions as $version) {
            self::assertStringContainsString('Applied  ' . $version, $stdout);
        }

        [$exit, $stdout, $stderr] = $this->runCommand(['migrate:rollback'], $environment);
        self::assertSame(0, $exit);
        self::assertStringContainsString('Rolled back: 2026_12_20_000000_create_articles_table', $stdout);
        self::assertSame('', $stderr);

        [$exit, $stdout, $stderr] = $this->runCommand(['migrate'], $environment);
        self::assertSame(0, $exit);
        self::assertStringContainsString('Applied: 2026_12_20_000000_create_articles_table', $stdout);
        self::assertSame('', $stderr);
    }

    public function test_make_migration_is_pending_then_applied_by_the_cli(): void
    {
        $this->requireMysql();
        $environment = $this->mysqlEnvironment();

        self::assertSame(0, $this->runCommand(['migrate'], $environment)[0]);
        [$exit, $stdout, $stderr] = $this->runCommand(['make:migration', 'create_notes_table'], $environment);
        self::assertSame(0, $exit);
        self::assertStringContainsString('Created: ', $stdout);
        self::assertSame('', $stderr);

        [$exit, $stdout, $stderr] = $this->runCommand(['migrate:status'], $environment);
        self::assertSame(0, $exit);
        self::assertStringContainsString('Pending  ', $stdout);
        self::assertSame('', $stderr);

        [$exit, $stdout, $stderr] = $this->runCommand(['migrate'], $environment);
        self::assertSame(0, $exit);
        self::assertStringContainsString('Applied: ', $stdout);
        self::assertSame('', $stderr);
    }

    public function test_commands_fail_cleanly_when_mysql_is_unreachable(): void
    {
        $seeders = $this->app . '/Private/App/Database/Seeders';
        if (!is_dir($seeders)) {
            mkdir($seeders, 0755, true);
        }
        file_put_contents($seeders . '/001_probe.php', <<<'PHP'
<?php
return new class () implements \Spider\Database\Seeding\SeederInterface {
    public function run(\Spider\Database\DatabaseInterface $db): void { $db->query('SELECT 1'); }
};
PHP);
        $environment = [
            'APP_ENV' => 'prod',
            'LOG_LEVEL' => 'warning',
            'DB_HOST' => '127.0.0.1',
            'DB_PORT' => '1',
            'DB_NAME' => 'spider_missing',
            'DB_USER' => 'root',
            'DB_PASS' => '',
        ];

        foreach (['migrate', 'migrate:rollback', 'migrate:status', 'db:seed'] as $command) {
            [$exit, $stdout, $stderr] = $this->runCommand([$command], $environment);
            self::assertSame(1, $exit, $command);
            self::assertSame('', $stdout, $command);
            self::assertNotSame('', trim($stderr), $command);
            self::assertSame(1, count(preg_split('/\R/', trim($stderr)) ?: []), $command);
            self::assertStringNotContainsString('Stack trace', $stderr, $command);
            self::assertStringNotContainsString('PHP Fatal error', $stderr, $command);
        }
    }

    public function test_rollback_rejects_invalid_step_values(): void
    {
        foreach (['abc', '0'] as $step) {
            [$exit, $stdout, $stderr] = $this->runCommand(['migrate:rollback', '--step=' . $step], [
                'DB_HOST' => '127.0.0.1',
                'DB_PORT' => '1',
                'DB_NAME' => 'spider_missing',
                'DB_USER' => 'root',
                'DB_PASS' => '',
            ]);
            self::assertSame(1, $exit);
            self::assertSame('', $stdout);
            self::assertSame('Usage: migrate:rollback [--step=N]' . PHP_EOL, $stderr);
        }
    }

    /**
     * @param list<string> $arguments
     * @param array<string, string> $overrides
     * @return array{int, string, string}
     */
    private function runCommand(array $arguments, array $overrides = []): array
    {
        $environment = getenv();
        $environment = is_array($environment) ? $environment : [];
        // A valid runtime environment, so a developer's own APP_* values never decide the outcome.
        $environment = array_merge($environment, [
            'APP_ENV' => 'prod',
            'APP_DEBUG' => 'false',
            'LOG_LEVEL' => 'warning',
            'APP_KEY' => base64_encode(str_repeat('k', 32)),
        ]);
        foreach ($overrides as $name => $value) {
            $environment[$name] = $value;
        }

        $process = proc_open(
            array_merge([PHP_BINARY, $this->app . '/bin/spider'], $arguments),
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            $this->app,
            $environment,
        );
        self::assertIsResource($process);
        $stdout = stream_get_contents($pipes[1]) ?: '';
        $stderr = stream_get_contents($pipes[2]) ?: '';
        fclose($pipes[1]);
        fclose($pipes[2]);

        return [proc_close($process), $stdout, $stderr];
    }

    /** @return array<string, string> */
    private function mysqlEnvironment(): array
    {
        return [
            'APP_ENV' => 'prod',
            'LOG_LEVEL' => 'warning',
            'DB_HOST' => self::environmentValue('SPIDER_TEST_MYSQL_HOST', '127.0.0.1'),
            'DB_PORT' => self::environmentValue('SPIDER_TEST_MYSQL_PORT', '3306'),
            'DB_NAME' => self::environmentValue('SPIDER_TEST_MYSQL_DATABASE', 'spider_test'),
            'DB_USER' => self::environmentValue('SPIDER_TEST_MYSQL_USER', 'root'),
            'DB_PASS' => self::environmentValue('SPIDER_TEST_MYSQL_PASSWORD', ''),
        ];
    }

    private function requireMysql(): void
    {
        if (!TestDatabase::mysqlConfigured()) {
            self::markTestSkipped('Set SPIDER_TEST_MYSQL_HOST to run the MySQL CLI checks.');
        }
    }

    private static function environmentValue(string $name, string $default): string
    {
        $value = getenv($name);

        return $value === false ? $default : $value;
    }

    private static function copyDirectory(string $source, string $target): void
    {
        mkdir($target, 0755, true);
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($source, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST,
        );
        foreach ($iterator as $item) {
            $relative = substr($item->getPathname(), strlen($source) + 1);
            $destination = $target . DIRECTORY_SEPARATOR . $relative;
            if ($item->isDir()) {
                mkdir($destination, 0755, true);
            } else {
                copy($item->getPathname(), $destination);
            }
        }
    }

    private static function removeDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($iterator as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($directory);
    }
}
