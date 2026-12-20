<?php

declare(strict_types=1);

namespace Tests\Functional;

use PHPUnit\Framework\TestCase;
use Tests\Functional\Support\BuiltInServer;
use Tests\Functional\Support\SkeletonApp;

/**
 * The web pipeline's session cookie follows one policy: HttpOnly, SameSite
 * Lax, path /, and Secure exactly when the request is HTTPS, including
 * HTTPS terminated by a trusted proxy.
 */
final class SessionCookieTest extends TestCase
{
    private static BuiltInServer $server;
    private static bool $shimCreated = false;

    public static function setUpBeforeClass(): void
    {
        self::$shimCreated = SkeletonApp::installAutoloadShim();
        // The built-in server's peer is 127.0.0.1, here a trusted proxy.
        self::$server = new BuiltInServer(SkeletonApp::root(), ['TRUSTED_PROXIES' => '127.0.0.1']);
        self::$server->start();
    }

    public static function tearDownAfterClass(): void
    {
        self::$server->stop();
        if (self::$shimCreated) {
            SkeletonApp::removeAutoloadShim();
        }
    }

    public function test_a_plain_http_request_gets_a_lax_http_only_cookie(): void
    {
        $cookie = self::$server->rawRequest('GET /login HTTP/1.0')['headers']['set-cookie'] ?? '';

        self::assertStringContainsString('HttpOnly', $cookie);
        self::assertStringContainsString('SameSite=Lax', $cookie);
        self::assertStringContainsString('path=/', $cookie);
        self::assertStringNotContainsString('secure', strtolower($cookie));
    }

    public function test_https_through_a_trusted_proxy_makes_the_cookie_secure(): void
    {
        $cookie = self::$server->rawRequest('GET /login HTTP/1.0', ['X-Forwarded-Proto' => 'https'])['headers']['set-cookie'] ?? '';

        self::assertStringContainsString('secure', strtolower($cookie));
        self::assertStringContainsString('SameSite=Lax', $cookie);
    }
}
