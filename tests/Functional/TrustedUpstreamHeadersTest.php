<?php

declare(strict_types=1);

namespace Tests\Functional;

/**
 * Through a trusted proxy, the request ID and trace context the proxy sends
 * are kept, so logs and traces line up across services. Without one, a
 * client cannot choose them; see ApiPipelineTest.
 */
final class TrustedUpstreamHeadersTest extends FunctionalTestCase
{
    private const TRACEPARENT = '00-4bf92f3577b34da6a3ce929d0e0e4736-00f067aa0ba902b7-01';

    protected static function serverEnvironment(): array
    {
        // The built-in server's peer is 127.0.0.1, here a trusted proxy.
        return ['TRUSTED_PROXIES' => '127.0.0.1', 'OTEL_EXPORTER_OTLP_ENDPOINT' => 'http://127.0.0.1:' . \Tests\Functional\Support\BuiltInServer::freePort()];
    }

    public function test_a_trusted_proxy_keeps_its_request_id(): void
    {
        $response = self::server()->rawRequest('GET /api/v1/health HTTP/1.0', ['X-Request-Id' => 'monitor-1234']);

        self::assertSame(200, $response['status']);
        self::assertSame('monitor-1234', $response['headers']['x-request-id'] ?? '');
    }

    public function test_a_trusted_proxy_continues_its_trace(): void
    {
        $response = self::server()->rawRequest('GET /api/v1/health HTTP/1.0', ['traceparent' => self::TRACEPARENT]);

        self::assertSame(200, $response['status']);
        self::assertStringStartsWith('00-4bf92f3577b34da6a3ce929d0e0e4736-', $response['headers']['traceparent'] ?? '');
    }
}
