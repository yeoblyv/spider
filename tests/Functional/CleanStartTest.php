<?php

declare(strict_types=1);

namespace Tests\Functional;

use PHPUnit\Framework\TestCase;
use Tests\Fixtures\Database\TestDatabase;
use Tests\Functional\Support\BuiltInServer;
use Tests\Functional\Support\SkeletonApp;

/**
 * Starts the sample application the way the Quickstart does, with an empty
 * cache and no database, and checks that every page it links to works: the
 * home page, the sign-in form, error pages, static assets and the health
 * endpoint. With MySQL configured (SPIDER_TEST_MYSQL_*), it also runs the
 * documented migrate and db:seed steps and checks the database-backed pages.
 */
final class CleanStartTest extends TestCase
{
    private static BuiltInServer $server;
    private static bool $shimCreated = false;

    public static function setUpBeforeClass(): void
    {
        self::$shimCreated = SkeletonApp::installAutoloadShim();

        // A route or config cache left by a developer machine would hide the
        // routes under test.
        foreach (['route:clear', 'config:clear', 'container:clear'] as $command) {
            [$exitCode, $output] = self::console([$command], self::noDatabaseEnv());
            self::assertSame(0, $exitCode, "{$command} failed: {$output}");
        }

        self::$server = new BuiltInServer(SkeletonApp::root(), self::noDatabaseEnv());
        self::$server->start();
    }

    public static function tearDownAfterClass(): void
    {
        self::$server->stop();
        if (self::$shimCreated) {
            SkeletonApp::removeAutoloadShim();
        }
    }

    public function test_the_console_starts_and_lists_the_database_commands(): void
    {
        [$exitCode, $output] = self::console([], self::noDatabaseEnv());

        self::assertSame(0, $exitCode, $output);
        self::assertStringContainsString('migrate', $output);
        self::assertStringContainsString('db:seed', $output);
    }

    public function test_the_home_page_links_to_the_sample_pages(): void
    {
        $response = self::$server->rawRequest('GET / HTTP/1.0');

        self::assertSame(200, $response['status']);
        self::assertStringStartsWith('text/html', $response['headers']['content-type'] ?? '');
        self::assertStringContainsString('Spider', $response['body']);
        self::assertStringContainsString('href="/login"', $response['body']);
        self::assertNoFatalError($response['body']);
    }

    public function test_the_sign_in_form_carries_a_csrf_token(): void
    {
        $response = self::$server->rawRequest('GET /login HTTP/1.0');

        self::assertSame(200, $response['status']);
        self::assertStringContainsString('name="_csrf"', $response['body']);
        self::assertNoFatalError($response['body']);
    }

    public function test_signing_in_without_a_csrf_token_is_forbidden(): void
    {
        $response = self::$server->rawRequest(
            'POST /login HTTP/1.0',
            ['Content-Type' => 'application/x-www-form-urlencoded'],
            'email=user%40example.com&password=secret',
        );

        self::assertSame(403, $response['status']);
    }

    public function test_signing_in_is_refused_with_a_generic_message(): void
    {
        $form = self::$server->rawRequest('GET /login HTTP/1.0');
        $cookie = explode(';', $form['headers']['set-cookie'] ?? '')[0];
        self::assertMatchesRegularExpression('/name="_csrf" value="([^"]+)"/', $form['body']);
        preg_match('/name="_csrf" value="([^"]+)"/', $form['body'], $token);

        $response = self::$server->rawRequest(
            'POST /login HTTP/1.0',
            ['Content-Type' => 'application/x-www-form-urlencoded', 'Cookie' => $cookie],
            http_build_query(['_csrf' => html_entity_decode($token[1]), 'email' => 'user@example.com', 'password' => 'not-echoed-secret']),
        );

        self::assertSame(422, $response['status']);
        self::assertStringContainsString('These credentials do not match our records.', $response['body']);
        self::assertStringNotContainsString('not-echoed-secret', $response['body']);
        self::assertNoFatalError($response['body']);
    }

    public function test_an_unknown_page_renders_the_404_template(): void
    {
        $response = self::$server->rawRequest('GET /does-not-exist HTTP/1.0');

        self::assertSame(404, $response['status']);
        self::assertStringStartsWith('text/html', $response['headers']['content-type'] ?? '');
        self::assertStringContainsString('Page not found', $response['body']);
    }

    public function test_the_stylesheet_is_served(): void
    {
        $response = self::$server->rawRequest('GET /assets/css/app.css HTTP/1.0');

        self::assertSame(200, $response['status']);
        self::assertStringStartsWith('text/css', $response['headers']['content-type'] ?? '');
    }

    public function test_the_search_page_renders_without_a_query(): void
    {
        $response = self::$server->rawRequest('GET /search HTTP/1.0');

        self::assertSame(200, $response['status']);
        self::assertNoFatalError($response['body']);
    }

    public function test_the_health_endpoint_answers(): void
    {
        $response = self::$server->rawRequest('GET /api/v1/health HTTP/1.0');

        self::assertSame(200, $response['status']);
        self::assertSame('ok', json_decode($response['body'], true)['status'] ?? null);
    }

    public function test_every_local_asset_the_templates_load_exists(): void
    {
        $views = SkeletonApp::root() . '/Private/App/Views';
        $public = SkeletonApp::root() . '/Public';
        $templates = [$views . '/layouts/main.php', $views . '/errors/404.php', $views . '/errors/500.php'];

        $checked = 0;
        foreach ($templates as $template) {
            $source = (string) file_get_contents($template);
            self::assertStringNotContainsString('//fonts.', $source, "{$template} loads a remote font.");
            preg_match_all('/<(?:link|script|img)\b[^>]*\b(?:href|src)="(\/[^"]*)"/i', $source, $matches);
            foreach ($matches[1] as $path) {
                self::assertFileExists($public . $path, "{$template} loads {$path}, which does not exist.");
                $checked++;
            }
        }
        self::assertGreaterThan(0, $checked);
    }

    public function test_with_mysql_migrate_and_seed_make_the_database_pages_work(): void
    {
        if (!TestDatabase::mysqlConfigured()) {
            self::markTestSkipped('Set SPIDER_TEST_MYSQL_HOST to run the database part of the clean start.');
        }
        TestDatabase::create();
        $env = [
            'APP_ENV' => 'prod',
            'APP_DEBUG' => 'false',
            'APP_KEY' => base64_encode(str_repeat('k', 32)),
            'LOG_LEVEL' => 'warning',
            'DB_HOST' => (string) getenv('SPIDER_TEST_MYSQL_HOST'),
            'DB_PORT' => (string) (getenv('SPIDER_TEST_MYSQL_PORT') ?: '3306'),
            'DB_NAME' => (string) (getenv('SPIDER_TEST_MYSQL_DATABASE') ?: 'spider_test'),
            'DB_USER' => (string) (getenv('SPIDER_TEST_MYSQL_USER') ?: 'root'),
            'DB_PASS' => (string) getenv('SPIDER_TEST_MYSQL_PASSWORD'),
        ];

        [$exitCode, $output] = self::console(['migrate'], $env);
        self::assertSame(0, $exitCode, $output);
        [$exitCode, $output] = self::console(['db:seed'], $env);
        self::assertSame(0, $exitCode, $output);
        [$exitCode, $output] = self::console(['migrate'], $env);
        self::assertSame(0, $exitCode, $output);
        self::assertStringContainsString('Nothing to migrate.', $output);

        $server = new BuiltInServer(SkeletonApp::root(), $env);
        $server->start();
        try {
            $ready = $server->rawRequest('GET /api/v1/ready HTTP/1.0');
            self::assertSame(200, $ready['status'], $ready['body']);
            self::assertSame('ok', json_decode($ready['body'], true)['status'] ?? null);

            $api = $server->rawRequest('GET /api/v1/search?q=Spider HTTP/1.0');
            self::assertSame(200, $api['status'], $api['body']);
            self::assertNotEmpty(json_decode($api['body'], true)['data'] ?? []);

            $page = $server->rawRequest('GET /search?q=Spider HTTP/1.0');
            self::assertSame(200, $page['status']);
            self::assertStringContainsString('Getting started with Spider', $page['body']);
        } finally {
            $server->stop();
        }
    }

    /** @return array<string, string> */
    private static function noDatabaseEnv(): array
    {
        return [
            'APP_ENV' => 'prod',
            'APP_DEBUG' => 'false',
            'APP_KEY' => base64_encode(str_repeat('k', 32)),
            'LOG_LEVEL' => 'warning',
            'DB_HOST' => '127.0.0.1',
            // An unused port, so any hidden database access fails loudly.
            'DB_PORT' => (string) self::unusedPort(),
            'DB_NAME' => 'spider',
            'DB_USER' => 'spider',
            'DB_PASS' => '',
        ];
    }

    /**
     * Runs bin/spider in the skeleton with $env on top of the current
     * environment (kept whole, so Windows keeps SystemRoot).
     *
     * @param list<string> $arguments
     * @param array<string, string> $env
     * @return array{0: int, 1: string} [exit code, stdout and stderr]
     */
    private static function console(array $arguments, array $env): array
    {
        $process = proc_open(
            [PHP_BINARY, 'bin/spider', ...$arguments],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            SkeletonApp::root(),
            array_merge(getenv(), $env),
        );
        if (!is_resource($process)) {
            throw new \RuntimeException('Could not run bin/spider.');
        }
        $output = (string) stream_get_contents($pipes[1]) . (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        return [proc_close($process), $output];
    }

    private static function unusedPort(): int
    {
        $server = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        if ($server === false) {
            throw new \RuntimeException("No free port: {$errstr}");
        }
        $port = (int) substr(strrchr((string) stream_socket_get_name($server, false), ':') ?: ':0', 1);
        fclose($server);

        return $port;
    }

    private static function assertNoFatalError(string $body): void
    {
        self::assertStringNotContainsString('Fatal error', $body);
        self::assertStringNotContainsString('Uncaught', $body);
    }
}
