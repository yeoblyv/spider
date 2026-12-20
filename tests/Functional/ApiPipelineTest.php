<?php

declare(strict_types=1);

namespace Tests\Functional;

use PHPUnit\Framework\Attributes\Group;
use Tests\Functional\Support\BuiltInServer;
use Tests\Functional\Support\SkeletonApp;

/**
 * The skeleton's /api pipeline as a client sees it through the front
 * controller and the real container: stateless JSON with the baseline
 * security headers and a request ID, CORS for the configured origin on
 * every answer, and errors as problem+json that show nothing of the
 * server. Without a database only the probes answer normally, because the
 * rate limiter runs before routing; the rest needs MySQL.
 */
final class ApiPipelineTest extends FunctionalTestCase
{
    private const ORIGIN = 'https://app.example.com';

    protected static function serverEnvironment(): array
    {
        return ['API_CORS_ORIGINS' => self::ORIGIN];
    }

    public function test_the_health_endpoint_answers_stateless_json_with_the_security_headers(): void
    {
        $response = self::server()->rawRequest('GET /api/v1/health HTTP/1.0', ['X-Request-Id' => 'monitor-1234']);

        self::assertSame(200, $response['status']);
        self::assertStringStartsWith('application/json', $response['headers']['content-type'] ?? '');
        self::assertSame(['status' => 'ok'], json_decode($response['body'], true));
        self::assertBaselineSecurityHeaders($response['headers']);
        self::assertArrayNotHasKey('content-security-policy', $response['headers']);
        self::assertArrayNotHasKey('set-cookie', $response['headers'], 'The API must not start a session.');
        // No proxy is trusted here, so a client cannot choose the request ID.
        self::assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $response['headers']['x-request-id'] ?? '');
    }

    public function test_a_wrong_method_is_answered_with_problem_json(): void
    {
        $response = self::server()->rawRequest('POST /api/v1/health HTTP/1.0');

        self::assertSame(405, $response['status']);
        self::assertSame('application/problem+json', $response['headers']['content-type'] ?? '');
        self::assertSame('no-store', $response['headers']['cache-control'] ?? '');
        $problem = json_decode($response['body'], true);
        self::assertIsArray($problem);
        self::assertSame(405, $problem['status'] ?? null);
        self::assertSame('Method Not Allowed', $problem['title'] ?? null);
        self::assertBaselineSecurityHeaders($response['headers']);
        self::assertArrayHasKey('x-request-id', $response['headers']);
        self::assertNoInternals($response['body']);
    }

    public function test_a_database_failure_is_a_bare_problem_json_500(): void
    {
        $response = self::server()->rawRequest('GET /api/v1/search?q=Spider HTTP/1.0');

        self::assertSame(500, $response['status']);
        self::assertSame('application/problem+json', $response['headers']['content-type'] ?? '');
        self::assertSame(['type' => 'about:blank', 'title' => 'Internal Server Error', 'status' => 500], json_decode($response['body'], true));
        self::assertNoInternals($response['body']);
        self::assertBaselineSecurityHeaders($response['headers']);
        self::assertArrayHasKey('x-request-id', $response['headers']);
    }

    public function test_cors_headers_reach_the_configured_origin_on_every_answer(): void
    {
        $ok = self::server()->rawRequest('GET /api/v1/health HTTP/1.0', ['Origin' => self::ORIGIN]);
        $error = self::server()->rawRequest('POST /api/v1/health HTTP/1.0', ['Origin' => self::ORIGIN]);
        $foreign = self::server()->rawRequest('GET /api/v1/health HTTP/1.0', ['Origin' => 'https://elsewhere.example']);
        // A preflight is answered before the rate limiter, so it needs no database.
        $preflight = self::server()->rawRequest('OPTIONS /api/v1/search HTTP/1.0', ['Origin' => self::ORIGIN, 'Access-Control-Request-Method' => 'GET']);

        self::assertSame(200, $ok['status']);
        self::assertSame(self::ORIGIN, $ok['headers']['access-control-allow-origin'] ?? '');
        self::assertSame('Origin', $ok['headers']['vary'] ?? '');
        self::assertSame(405, $error['status']);
        self::assertSame(self::ORIGIN, $error['headers']['access-control-allow-origin'] ?? '');
        self::assertSame(200, $foreign['status']);
        self::assertArrayNotHasKey('access-control-allow-origin', $foreign['headers']);
        self::assertSame(204, $preflight['status'], $preflight['body']);
        self::assertSame(self::ORIGIN, $preflight['headers']['access-control-allow-origin'] ?? '');
        self::assertStringContainsString('GET', $preflight['headers']['access-control-allow-methods'] ?? '');
    }

    #[Group('mysql')]
    public function test_with_mysql_an_unknown_api_path_is_a_problem_json_404(): void
    {
        $server = self::migratedMysqlServer();
        try {
            $response = $server->rawRequest('GET /api/v1/does-not-exist HTTP/1.0');
        } finally {
            $server->stop();
        }

        self::assertSame(404, $response['status'], $response['body']);
        self::assertSame('application/problem+json', $response['headers']['content-type'] ?? '');
        $problem = json_decode($response['body'], true);
        self::assertIsArray($problem);
        self::assertSame(404, $problem['status'] ?? null);
        self::assertSame('Not Found', $problem['title'] ?? null);
        self::assertNoInternals($response['body']);
    }

    #[Group('mysql')]
    public function test_with_mysql_the_rate_limit_answers_429_and_spares_the_probes(): void
    {
        $server = self::migratedMysqlServer();
        try {
            $first = $server->rawRequest('GET /api/v1/search?q=Spider HTTP/1.0');
            self::assertSame(200, $first['status'], $first['body']);
            $limit = (int) ($first['headers']['x-ratelimit-limit'] ?? '0');
            self::assertGreaterThan(0, $limit);
            // Keeps the loop below short; raise it if the skeleton's limit grows.
            self::assertLessThanOrEqual(200, $limit);
            self::assertSame((string) ($limit - 1), $first['headers']['x-ratelimit-remaining'] ?? '');

            for ($hit = 2; $hit <= $limit; $hit++) {
                $response = $server->rawRequest('GET /api/v1/search?q=Spider HTTP/1.0');
                self::assertSame(200, $response['status'], "Request {$hit} of {$limit}: {$response['body']}");
            }
            $limited = $server->rawRequest('GET /api/v1/search?q=Spider HTTP/1.0');
            $health = $server->rawRequest('GET /api/v1/health HTTP/1.0');
            $ready = $server->rawRequest('GET /api/v1/ready HTTP/1.0');
        } finally {
            $server->stop();
        }

        self::assertSame(429, $limited['status'], $limited['body']);
        self::assertSame('application/problem+json', $limited['headers']['content-type'] ?? '');
        self::assertSame('0', $limited['headers']['x-ratelimit-remaining'] ?? '');
        self::assertGreaterThan(0, (int) ($limited['headers']['retry-after'] ?? '0'));
        // A saturated API must not look dead or unready to an orchestrator.
        self::assertSame(200, $health['status'], $health['body']);
        self::assertSame(200, $ready['status'], $ready['body']);
    }

    /** A server on the migrated MySQL test schema; the caller stops it. */
    private static function migratedMysqlServer(): BuiltInServer
    {
        $env = self::mysqlEnvironment();
        [$exitCode, $stdout, $stderr] = self::console(['migrate'], $env);
        self::assertSame(0, $exitCode, $stdout . $stderr);

        $server = new BuiltInServer(SkeletonApp::root(), $env);
        $server->start();

        return $server;
    }
}
