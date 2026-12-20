<?php

declare(strict_types=1);

namespace Tests\Functional;

use PHPUnit\Framework\TestCase;
use Tests\Functional\Support\BuiltInServer;
use Tests\Functional\Support\SkeletonApp;

/**
 * Sends unusual and malformed requests to the skeleton application's front
 * controller under the built-in server. None of them may end in a fatal error; malformed requests
 * get a plain 400, unusual but valid paths are routed as written.
 */
final class MalformedRequestTest extends TestCase
{
    private static BuiltInServer $server;
    private static string $public;
    private static string $fixtureDir;
    private static string $fixtureName;
    private static bool $shimCreated = false;

    public static function setUpBeforeClass(): void
    {
        $root = SkeletonApp::root();
        self::$shimCreated = SkeletonApp::installAutoloadShim();
        self::$public = $root . DIRECTORY_SEPARATOR . 'Public';
        $suffix = bin2hex(random_bytes(6));
        self::$fixtureDir = 'functional-' . $suffix;
        self::$fixtureName = 'fixture-' . $suffix . '.css';
        mkdir(self::$public . DIRECTORY_SEPARATOR . self::$fixtureDir);
        file_put_contents(self::$public . DIRECTORY_SEPARATOR . self::$fixtureDir . DIRECTORY_SEPARATOR . self::$fixtureName, 'from-subdirectory');
        file_put_contents(self::$public . DIRECTORY_SEPARATOR . self::$fixtureName, 'from-root');

        self::$server = new BuiltInServer($root);
        self::$server->start();
    }

    public static function tearDownAfterClass(): void
    {
        self::$server->stop();
        @unlink(self::$public . DIRECTORY_SEPARATOR . self::$fixtureDir . DIRECTORY_SEPARATOR . self::$fixtureName);
        @rmdir(self::$public . DIRECTORY_SEPARATOR . self::$fixtureDir);
        @unlink(self::$public . DIRECTORY_SEPARATOR . self::$fixtureName);
        if (self::$shimCreated) {
            SkeletonApp::removeAutoloadShim();
        }
    }

    public function test_triple_slash_path_is_routed_not_fatal(): void
    {
        $response = self::$server->rawRequest('GET ///x HTTP/1.0');

        self::assertSame(404, $response['status']);
        self::assertNoFatalError($response['body']);
    }

    public function test_colon_in_path_is_routed_not_fatal(): void
    {
        $response = self::$server->rawRequest('GET /time/12:30 HTTP/1.0');

        self::assertSame(404, $response['status']);
        self::assertNoFatalError($response['body']);
    }

    public function test_leading_double_slash_is_not_rewritten_to_another_route(): void
    {
        $response = self::$server->rawRequest('GET //x/api/v1/health HTTP/1.0');

        self::assertSame(404, $response['status']);
        self::assertNoFatalError($response['body']);
    }

    public function test_ipv6_host_is_served(): void
    {
        $response = self::$server->rawRequest('GET /api/v1/health HTTP/1.0', ['Host' => '[::1]:' . self::$server->port()]);

        self::assertSame(200, $response['status']);
        self::assertStringContainsString('application/json', $response['headers']['content-type'] ?? '');
    }

    public function test_malformed_host_gets_a_plain_400(): void
    {
        $response = self::$server->rawRequest('GET / HTTP/1.0', ['Host' => 'example.com:abc']);

        self::assertSame(400, $response['status']);
        self::assertSame('400 Bad Request', $response['body']);
        self::assertSame('no-store', $response['headers']['cache-control'] ?? '');
    }

    /**
     * The built-in server itself drops a bare relative target such as 'foo'
     * before PHP runs, so these targets reach the front controller instead.
     *
     * @return iterable<string, array{string}>
     */
    public static function malformedTargets(): iterable
    {
        yield 'asterisk form' => ['OPTIONS * HTTP/1.0'];
        yield 'absolute form without host' => ['GET http:///x HTTP/1.0'];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('malformedTargets')]
    public function test_malformed_request_target_gets_a_plain_400(string $requestLine): void
    {
        $response = self::$server->rawRequest($requestLine);

        self::assertSame(400, $response['status']);
        self::assertSame('400 Bad Request', $response['body']);
    }

    public function test_absolute_form_target_is_routed(): void
    {
        $response = self::$server->rawRequest('GET http://example.com/api/v1/health HTTP/1.0');

        self::assertSame(200, $response['status']);
    }

    public function test_static_file_in_a_subdirectory_is_served_from_that_subdirectory(): void
    {
        $response = self::$server->rawRequest('GET /' . self::$fixtureDir . '/' . self::$fixtureName . ' HTTP/1.0');

        self::assertSame(200, $response['status']);
        self::assertSame('from-subdirectory', $response['body']);
    }

    private static function assertNoFatalError(string $body): void
    {
        self::assertStringNotContainsString('Fatal error', $body);
        self::assertStringNotContainsString('Stack trace', $body);
    }
}
