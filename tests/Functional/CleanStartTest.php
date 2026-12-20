<?php

declare(strict_types=1);

namespace Tests\Functional;

use PHPUnit\Framework\Attributes\Group;
use Tests\Functional\Support\BuiltInServer;
use Tests\Functional\Support\SkeletonApp;

/**
 * Starts the sample application the way the Quickstart does, with an empty
 * cache and no database, and checks that every page it links to works: the
 * home page, the sign-in form, error pages, static assets and the health
 * endpoint. With MySQL configured (SPIDER_TEST_MYSQL_*), it also runs the
 * documented migrate and db:seed steps and checks the database-backed pages.
 */
final class CleanStartTest extends FunctionalTestCase
{
    public function test_the_console_starts_and_lists_the_database_commands(): void
    {
        [$exitCode, $output, $errors] = self::console([]);

        self::assertSame(0, $exitCode, $output . $errors);
        self::assertStringContainsString('migrate', $output);
        self::assertStringContainsString('db:seed', $output);
    }

    public function test_the_home_page_links_to_the_sample_pages(): void
    {
        $response = self::server()->rawRequest('GET / HTTP/1.0');

        self::assertSame(200, $response['status']);
        self::assertStringStartsWith('text/html', $response['headers']['content-type'] ?? '');
        self::assertStringContainsString('Spider', $response['body']);
        self::assertStringContainsString('href="/login"', $response['body']);
        self::assertNoInternals($response['body']);
    }

    public function test_the_sign_in_form_carries_a_csrf_token(): void
    {
        $response = self::server()->rawRequest('GET /login HTTP/1.0');

        self::assertSame(200, $response['status']);
        self::assertStringContainsString('name="_csrf"', $response['body']);
        self::assertNoInternals($response['body']);
    }

    public function test_signing_in_without_a_csrf_token_is_forbidden(): void
    {
        $response = self::server()->rawRequest(
            'POST /login HTTP/1.0',
            ['Content-Type' => 'application/x-www-form-urlencoded'],
            'email=user%40example.com&password=secret',
        );

        self::assertSame(403, $response['status']);
    }

    public function test_signing_in_is_refused_with_a_generic_message(): void
    {
        $form = self::server()->rawRequest('GET /login HTTP/1.0');
        $cookie = explode(';', $form['headers']['set-cookie'] ?? '')[0];
        self::assertMatchesRegularExpression('/name="_csrf" value="([^"]+)"/', $form['body']);
        preg_match('/name="_csrf" value="([^"]+)"/', $form['body'], $token);

        $response = self::server()->rawRequest(
            'POST /login HTTP/1.0',
            ['Content-Type' => 'application/x-www-form-urlencoded', 'Cookie' => $cookie],
            http_build_query(['_csrf' => html_entity_decode($token[1]), 'email' => 'user@example.com', 'password' => 'not-echoed-secret']),
        );

        self::assertSame(422, $response['status']);
        self::assertStringContainsString('These credentials do not match our records.', $response['body']);
        self::assertStringNotContainsString('not-echoed-secret', $response['body']);
        self::assertNoInternals($response['body']);
    }

    public function test_an_unknown_page_renders_the_404_template(): void
    {
        $response = self::server()->rawRequest('GET /does-not-exist HTTP/1.0');

        self::assertSame(404, $response['status']);
        self::assertStringStartsWith('text/html', $response['headers']['content-type'] ?? '');
        self::assertStringContainsString('Page not found', $response['body']);
    }

    public function test_the_stylesheet_is_served(): void
    {
        $response = self::server()->rawRequest('GET /assets/css/app.css HTTP/1.0');

        self::assertSame(200, $response['status']);
        self::assertStringStartsWith('text/css', $response['headers']['content-type'] ?? '');
    }

    public function test_the_search_page_renders_without_a_query(): void
    {
        $response = self::server()->rawRequest('GET /search HTTP/1.0');

        self::assertSame(200, $response['status']);
        self::assertNoInternals($response['body']);
    }

    public function test_the_health_endpoint_answers(): void
    {
        $response = self::server()->rawRequest('GET /api/v1/health HTTP/1.0');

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

    #[Group('mysql')]
    public function test_with_mysql_migrate_and_seed_make_the_database_pages_work(): void
    {
        $env = self::mysqlEnvironment();

        [$exitCode, $output, $errors] = self::console(['migrate'], $env);
        self::assertSame(0, $exitCode, $output . $errors);
        [$exitCode, $output, $errors] = self::console(['db:seed'], $env);
        self::assertSame(0, $exitCode, $output . $errors);
        [$exitCode, $output, $errors] = self::console(['migrate'], $env);
        self::assertSame(0, $exitCode, $output . $errors);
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
}
