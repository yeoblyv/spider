<?php

declare(strict_types=1);

namespace Tests\Functional;

/**
 * The readiness probe must report an unreachable database as 503
 * `unavailable`. It is exempt from the database-backed rate limiter, which
 * would otherwise fail first and turn the answer into a 500.
 */
final class ReadinessProbeTest extends FunctionalTestCase
{
    public function test_readiness_answers_503_when_the_database_is_down(): void
    {
        // SkeletonApp::environment() points DB_PORT at an unused port: connections are refused at once.
        $response = self::server()->rawRequest('GET /api/v1/ready HTTP/1.0');

        self::assertSame(503, $response['status'], $response['body']);
        self::assertStringContainsString('"status":"unavailable"', $response['body']);
    }
}
