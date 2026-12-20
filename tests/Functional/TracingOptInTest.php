<?php

declare(strict_types=1);

namespace Tests\Functional;

use PHPUnit\Framework\TestCase;
use Tests\Functional\Support\BuiltInServer;
use Tests\Functional\Support\SkeletonApp;

/**
 * Request tracing is experimental and switched on only by
 * OTEL_EXPORTER_OTLP_ENDPOINT. Without it the front controller builds no
 * TracingMiddleware, so a request writes no span line to the application
 * log and gets no traceparent header back.
 */
final class TracingOptInTest extends TestCase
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

    public function test_without_an_otlp_endpoint_a_request_writes_no_span(): void
    {
        $requestId = 'tracing-off-' . bin2hex(random_bytes(8));

        [$response, $log] = self::requestHealth(['OTEL_EXPORTER_OTLP_ENDPOINT' => ''], $requestId);

        self::assertSame(200, $response['status'], $response['body']);
        // The request line proves the log under test is the one the server wrote to.
        self::assertMatchesRegularExpression('/GET \/api\/v1\/health -> .*' . preg_quote($requestId, '/') . '/', $log);
        self::assertDoesNotMatchRegularExpression('/\.[A-Z]+: span /', $log);
        self::assertArrayNotHasKey('traceparent', $response['headers']);
    }

    public function test_with_an_otlp_endpoint_the_request_is_traced(): void
    {
        $requestId = 'tracing-on-' . bin2hex(random_bytes(8));
        // Nothing listens there: the export fails, is logged and never fails the request.
        $endpoint = 'http://127.0.0.1:' . self::unusedPort() . '/v1/traces';

        [$response, $log] = self::requestHealth(['OTEL_EXPORTER_OTLP_ENDPOINT' => $endpoint], $requestId);

        self::assertSame(200, $response['status'], $response['body']);
        self::assertArrayHasKey('traceparent', $response['headers']);
        self::assertStringContainsString('Span export failed', $log);
    }

    /**
     * Sends GET /api/v1/health to the skeleton in dev mode and returns the
     * response with everything the request appended to the dev log.
     *
     * @param array<string, string> $env
     * @return array{0: array{status: int, headers: array<string, string>, body: string}, 1: string}
     */
    private static function requestHealth(array $env, string $requestId): array
    {
        $logDir = SkeletonApp::root() . DIRECTORY_SEPARATOR . 'Private' . DIRECTORY_SEPARATOR . 'Logs';
        $before = self::logSizes($logDir);

        $server = new BuiltInServer(SkeletonApp::root(), $env + [
            'APP_ENV' => 'dev',
            'APP_DEBUG' => 'false',
            'LOG_LEVEL' => 'debug',
        ]);
        $server->start();
        try {
            $response = $server->rawRequest('GET /api/v1/health HTTP/1.0', ['X-Request-Id' => $requestId]);
        } finally {
            $server->stop();
        }

        $appended = '';
        foreach (self::logSizes($logDir) as $file => $size) {
            $offset = $before[$file] ?? 0;
            if ($size > $offset) {
                $appended .= (string) file_get_contents($file, false, null, $offset);
            }
        }

        return [$response, $appended];
    }

    /** @return array<string, int> Size of each dev application log file, by path. */
    private static function logSizes(string $logDir): array
    {
        clearstatcache();
        $sizes = [];
        foreach (glob($logDir . DIRECTORY_SEPARATOR . 'dev.spider-*.log') ?: [] as $file) {
            $sizes[$file] = (int) filesize($file);
        }

        return $sizes;
    }

    private static function unusedPort(): int
    {
        $server = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        if ($server === false) {
            throw new \RuntimeException("No free port: {$errstr}");
        }
        $name = (string) stream_socket_get_name($server, false);
        fclose($server);

        return (int) substr($name, (int) strrpos($name, ':') + 1);
    }
}
