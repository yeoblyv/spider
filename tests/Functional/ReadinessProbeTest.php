<?php

declare(strict_types=1);

namespace Tests\Functional;

use PHPUnit\Framework\TestCase;
use Tests\Functional\Support\BuiltInServer;
use Tests\Functional\Support\SkeletonApp;

/**
 * The readiness probe must report an unreachable database as 503
 * `unavailable`. It is exempt from the database-backed rate limiter, which
 * would otherwise fail first and turn the answer into a 500.
 */
final class ReadinessProbeTest extends TestCase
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

    public function test_readiness_answers_503_when_the_database_is_down(): void
    {
        // BuiltInServer points DB_PORT at an unused port: connections are refused at once.
        $server = new BuiltInServer(SkeletonApp::root());
        $server->start();
        try {
            $response = $server->rawRequest('GET /api/v1/ready HTTP/1.0');
        } finally {
            $server->stop();
        }

        self::assertSame(503, $response['status'], $response['body']);
        self::assertStringContainsString('"status":"unavailable"', $response['body']);
    }
}
