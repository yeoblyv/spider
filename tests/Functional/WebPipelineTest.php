<?php

declare(strict_types=1);

namespace Tests\Functional;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Functional\Support\SkeletonApp;

/**
 * The skeleton's web pipeline as a client sees it through the front
 * controller and the real container: security headers and a request ID on
 * every answer, CSRF checked before routing, files served from the document
 * root, and error answers that show nothing of the server. There is no
 * database, so a page that needs one fails.
 */
final class WebPipelineTest extends FunctionalTestCase
{
    private const STATIC_CONTENT = 'served from the document root';

    private static string $staticFile;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$staticFile = 'functional-' . bin2hex(random_bytes(6)) . '.txt';
        file_put_contents(self::publicPath(self::$staticFile), self::STATIC_CONTENT);
    }

    public static function tearDownAfterClass(): void
    {
        @unlink(self::publicPath(self::$staticFile));
        parent::tearDownAfterClass();
    }

    public function test_an_unknown_page_carries_the_security_headers_and_a_request_id(): void
    {
        $first = self::server()->rawRequest('GET /does-not-exist HTTP/1.0');
        $second = self::server()->rawRequest('GET /does-not-exist HTTP/1.0');

        self::assertSame(404, $first['status']);
        self::assertBaselineSecurityHeaders($first['headers']);
        self::assertNotSame(self::scriptNonce($first['headers']), self::scriptNonce($second['headers']), 'The CSP nonce must change with every request.');
        self::assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $first['headers']['x-request-id'] ?? '');
        self::assertNotSame($first['headers']['x-request-id'] ?? '', $second['headers']['x-request-id'] ?? '');
        self::assertNoInternals($first['body']);
    }

    /**
     * /search only answers GET, so a 403 rather than a 405 shows that the
     * token is checked before routing.
     *
     * @return iterable<string, array{string}>
     */
    public static function unsafeRequests(): iterable
    {
        yield 'POST' => ['POST /search HTTP/1.0'];
        yield 'PUT' => ['PUT /search HTTP/1.0'];
        yield 'PATCH' => ['PATCH /search HTTP/1.0'];
        yield 'DELETE' => ['DELETE /search HTTP/1.0'];
        yield 'POST to an unknown path' => ['POST /does-not-exist HTTP/1.0'];
    }

    #[DataProvider('unsafeRequests')]
    public function test_an_unsafe_request_without_a_csrf_token_is_refused_before_routing(string $requestLine): void
    {
        $response = self::server()->rawRequest($requestLine, ['Content-Type' => 'application/x-www-form-urlencoded'], 'q=Spider');

        self::assertSame(403, $response['status']);
        self::assertStringStartsWith('text/plain', $response['headers']['content-type'] ?? '');
        self::assertSame('Forbidden: invalid CSRF token', $response['body']);
        self::assertBaselineSecurityHeaders($response['headers']);
    }

    public function test_a_wrong_method_with_a_valid_csrf_token_gets_405_and_the_allowed_methods(): void
    {
        [$cookie, $token] = self::csrfSession();

        $search = self::server()->rawRequest('PUT /search HTTP/1.0', ['Cookie' => $cookie, 'X-CSRF-Token' => $token]);
        $login = self::server()->rawRequest('DELETE /login HTTP/1.0', ['Cookie' => $cookie, 'X-CSRF-Token' => $token]);

        self::assertSame(405, $search['status'], $search['body']);
        self::assertSame('GET, HEAD, OPTIONS', $search['headers']['allow'] ?? '');
        self::assertBaselineSecurityHeaders($search['headers']);
        self::assertNoInternals($search['body']);
        self::assertSame(405, $login['status'], $login['body']);
        self::assertSame('GET, HEAD, OPTIONS, POST', $login['headers']['allow'] ?? '');
    }

    public function test_a_file_at_the_top_of_the_document_root_is_served_with_its_content_type(): void
    {
        $response = self::server()->rawRequest('GET /' . self::$staticFile . ' HTTP/1.0');

        self::assertSame(200, $response['status']);
        self::assertStringStartsWith('text/plain', $response['headers']['content-type'] ?? '');
        self::assertSame(self::STATIC_CONTENT, $response['body']);
        self::assertBaselineSecurityHeaders($response['headers']);
    }

    /**
     * A session is started only when a page renders a form, so static
     * files, error pages and refused requests send no session cookie and no
     * session cache headers.
     *
     * @return iterable<string, array{string}>
     */
    public static function requestsWithoutAForm(): iterable
    {
        yield 'stylesheet' => ['GET /assets/css/app.css HTTP/1.0'];
        yield 'unknown page' => ['GET /does-not-exist HTTP/1.0'];
        yield 'HEAD of an unknown page' => ['HEAD /does-not-exist HTTP/1.0'];
        yield 'POST without a token' => ['POST /search HTTP/1.0'];
    }

    #[DataProvider('requestsWithoutAForm')]
    public function test_a_request_that_renders_no_form_starts_no_session(string $requestLine): void
    {
        $response = self::server()->rawRequest($requestLine);

        self::assertArrayNotHasKey('set-cookie', $response['headers']);
        self::assertArrayNotHasKey('pragma', $response['headers']);
        self::assertArrayNotHasKey('expires', $response['headers']);
    }

    public function test_a_page_with_a_form_starts_the_session(): void
    {
        $response = self::server()->rawRequest('GET /login HTTP/1.0');

        self::assertSame(200, $response['status']);
        self::assertArrayHasKey('set-cookie', $response['headers']);
    }

    public function test_a_database_failure_renders_the_generic_error_page(): void
    {
        $response = self::server()->rawRequest('GET /search?q=Spider HTTP/1.0');

        self::assertSame(500, $response['status']);
        self::assertStringStartsWith('text/html', $response['headers']['content-type'] ?? '');
        self::assertStringContainsString('Something went wrong', $response['body']);
        self::assertNoInternals($response['body']);
        self::assertBaselineSecurityHeaders($response['headers']);
        self::assertArrayHasKey('x-request-id', $response['headers']);
    }

    /** @param array<string, string> $headers */
    private static function scriptNonce(array $headers): string
    {
        $policy = $headers['content-security-policy'] ?? '';
        self::assertMatchesRegularExpression("/(?:^|;)\\s*script-src [^;]*'nonce-[A-Za-z0-9+\\/_-]+=*'/", $policy, 'The CSP has no script nonce.');
        preg_match("/'nonce-([A-Za-z0-9+\\/_-]+=*)'/", $policy, $match);

        return $match[1];
    }

    /** @return array{0: string, 1: string} The session cookie and the CSRF token of a fresh sign-in form. */
    private static function csrfSession(): array
    {
        $form = self::server()->rawRequest('GET /login HTTP/1.0');
        self::assertSame(1, preg_match('/name="_csrf" value="([^"]+)"/', $form['body'], $token), 'The sign-in form has no CSRF token.');

        return [explode(';', $form['headers']['set-cookie'] ?? '')[0], html_entity_decode($token[1])];
    }

    private static function publicPath(string $file): string
    {
        return SkeletonApp::root() . DIRECTORY_SEPARATOR . 'Public' . DIRECTORY_SEPARATOR . $file;
    }
}
