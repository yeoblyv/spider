<?php

declare(strict_types=1);

namespace Tests\Functional;

use PHPUnit\Framework\TestCase;
use Tests\Functional\Support\BuiltInServer;
use Tests\Functional\Support\SkeletonApp;

/**
 * HEAD and plain OPTIONS requests against the application skeleton, through
 * both pipelines of its front controller. Uptime monitors and load balancers
 * probe with HEAD, so a GET route must answer it with the GET status.
 */
final class HeadAndOptionsRequestTest extends TestCase
{
    private static BuiltInServer $server;
    private static bool $shimCreated = false;

    public static function setUpBeforeClass(): void
    {
        self::$shimCreated = SkeletonApp::installAutoloadShim();
        self::$server = new BuiltInServer(SkeletonApp::root());
        self::$server->start();
    }

    public static function tearDownAfterClass(): void
    {
        self::$server->stop();
        if (self::$shimCreated) {
            SkeletonApp::removeAutoloadShim();
        }
    }

    public function test_head_on_the_health_route_answers_200_without_a_body(): void
    {
        $response = self::$server->rawRequest('HEAD /api/v1/health HTTP/1.0');

        self::assertSame(200, $response['status']);
        self::assertStringStartsWith('application/json', $response['headers']['content-type'] ?? '');
        self::assertSame('', $response['body']);
    }

    public function test_head_on_the_readiness_route_answers_with_the_get_status(): void
    {
        $get = self::$server->rawRequest('GET /api/v1/ready HTTP/1.0');
        $head = self::$server->rawRequest('HEAD /api/v1/ready HTTP/1.0');

        self::assertSame($get['status'], $head['status'], $get['body']);
        self::assertSame('', $head['body']);
    }

    public function test_plain_options_on_a_web_route_lists_the_allowed_methods(): void
    {
        $response = self::$server->rawRequest('OPTIONS /search HTTP/1.0');

        self::assertSame(204, $response['status']);
        self::assertSame('GET, HEAD, OPTIONS', $response['headers']['allow'] ?? '');
    }

    public function test_a_method_mismatch_lists_head_and_options(): void
    {
        $response = self::$server->rawRequest('POST /api/v1/health HTTP/1.0');

        self::assertSame(405, $response['status']);
        self::assertSame('GET, HEAD, OPTIONS', $response['headers']['allow'] ?? '');
    }

    public function test_head_on_a_static_file_answers_200_without_a_body(): void
    {
        $file = SkeletonApp::root() . DIRECTORY_SEPARATOR . 'Public' . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'css' . DIRECTORY_SEPARATOR . 'app.css';

        $response = self::$server->rawRequest('HEAD /assets/css/app.css HTTP/1.0');

        self::assertSame(200, $response['status']);
        self::assertSame((string)filesize($file), $response['headers']['content-length'] ?? '');
        self::assertSame('', $response['body']);
    }
}
