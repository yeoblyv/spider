<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Factory;

use PHPUnit\Framework\Attributes\BackupGlobals;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Spider\Http\ClientIp;
use Spider\Http\Exception\BadRequestHttpException;
use Spider\Http\Factory\ServerRequestFactory;
use Spider\Http\TrustedProxies;

final class ServerRequestFactoryTest extends TestCase
{
    private ServerRequestFactory $factory;

    protected function setUp(): void
    {
        $this->factory = new ServerRequestFactory();
    }

    public function test_it_splits_path_and_query(): void
    {
        $uri = $this->request(['REQUEST_URI' => '/a/b?x=1'])->getUri();

        self::assertSame('/a/b', $uri->getPath());
        self::assertSame('x=1', $uri->getQuery());
    }

    public function test_query_string_parameter_takes_precedence(): void
    {
        $uri = $this->request(['REQUEST_URI' => '/x:1?y=2', 'QUERY_STRING' => 'z=3'])->getUri();

        self::assertSame('/x:1', $uri->getPath());
        self::assertSame('z=3', $uri->getQuery());
    }

    /** @return iterable<string, array{string}> */
    public static function unusualButValidPaths(): iterable
    {
        yield 'leading double slash' => ['//admin/secret'];
        yield 'triple slash' => ['///x'];
        yield 'colon in segment' => ['/time/12:30'];
        yield 'colon in middle segment' => ['/a/1:2/'];
        yield 'colon after name' => ['/user:123'];
        yield 'port-like suffix' => ['/a:65536'];
    }

    #[DataProvider('unusualButValidPaths')]
    public function test_it_keeps_unusual_paths_verbatim(string $path): void
    {
        self::assertSame($path, $this->request(['REQUEST_URI' => $path])->getUri()->getPath());
    }

    public function test_it_accepts_an_absolute_form_target(): void
    {
        $uri = $this->request(['REQUEST_URI' => 'http://example.com/api/x?y=1', 'HTTP_HOST' => 'other.test'])->getUri();

        self::assertSame('/api/x', $uri->getPath());
        self::assertSame('y=1', $uri->getQuery());
        self::assertSame('example.com', $uri->getHost());
    }

    /** @return iterable<string, array{string}> */
    public static function malformedTargets(): iterable
    {
        yield 'relative' => ['foo'];
        yield 'asterisk' => ['*'];
        yield 'empty' => [''];
        yield 'absolute without authority' => ['http:///x'];
    }

    #[DataProvider('malformedTargets')]
    public function test_it_rejects_malformed_targets(string $target): void
    {
        $this->expectException(BadRequestHttpException::class);

        $this->request(['REQUEST_URI' => $target]);
    }

    public function test_a_missing_request_uri_means_the_root(): void
    {
        self::assertSame('/', $this->factory->fromArrays(['HTTP_HOST' => 'example.com'])->getUri()->getPath());
    }

    public function test_server_port_is_used_when_host_has_none(): void
    {
        $uri = $this->request(['HTTP_HOST' => 'example.com', 'SERVER_PORT' => '8080'])->getUri();

        self::assertSame('example.com', $uri->getHost());
        self::assertSame(8080, $uri->getPort());
    }

    /** @return iterable<string, array{string, string, int|null}> */
    public static function validHosts(): iterable
    {
        yield 'name with port' => ['example.com:8080', 'example.com', 8080];
        yield 'ipv6 with port' => ['[::1]:8080', '[::1]', 8080];
        yield 'ipv6 without port' => ['[2001:db8::1]', '[2001:db8::1]', null];
        yield 'empty port' => ['example.com:', 'example.com', null];
        yield 'ipv4' => ['127.0.0.1:9000', '127.0.0.1', 9000];
    }

    #[DataProvider('validHosts')]
    public function test_it_accepts_valid_hosts(string $value, string $host, ?int $port): void
    {
        $uri = $this->factory->fromArrays(['REQUEST_URI' => '/', 'HTTP_HOST' => $value])->getUri();

        self::assertSame($host, $uri->getHost());
        self::assertSame($port, $uri->getPort());
    }

    public function test_a_bare_ipv6_server_name_is_bracketed(): void
    {
        $uri = $this->factory->fromArrays(['REQUEST_URI' => '/', 'SERVER_NAME' => '::1'])->getUri();

        self::assertSame('[::1]', $uri->getHost());
    }

    /** @return iterable<string, array{string}> */
    public static function malformedHosts(): iterable
    {
        yield 'letters as port' => ['example.com:abc'];
        yield 'port zero' => ['example.com:0'];
        yield 'port too large' => ['example.com:99999'];
        yield 'space in name' => ['exa mple.com'];
        yield 'unclosed bracket' => ['[::1'];
        yield 'invalid ipv6' => ['[zz::1]'];
    }

    #[DataProvider('malformedHosts')]
    public function test_it_rejects_malformed_hosts(string $value): void
    {
        $this->expectException(BadRequestHttpException::class);

        $this->factory->fromArrays(['REQUEST_URI' => '/', 'HTTP_HOST' => $value]);
    }

    public function test_an_out_of_range_server_port_is_ignored(): void
    {
        $uri = $this->request(['HTTP_HOST' => 'example.com', 'SERVER_PORT' => '0'])->getUri();

        self::assertNull($uri->getPort());
    }

    public function test_static_file_script_name_keeps_the_path(): void
    {
        $uri = $this->request(['REQUEST_URI' => '/static/f.txt', 'SCRIPT_NAME' => '/static/f.txt'])->getUri();

        self::assertSame('/static/f.txt', $uri->getPath());
    }

    public function test_front_controller_directory_is_stripped(): void
    {
        $uri = $this->request(['REQUEST_URI' => '/app/users', 'SCRIPT_NAME' => '/app/index.php'])->getUri();

        self::assertSame('/users', $uri->getPath());
    }

    public function test_front_controller_directory_is_stripped_only_on_a_segment_boundary(): void
    {
        $uri = $this->request(['REQUEST_URI' => '/application', 'SCRIPT_NAME' => '/app/index.php'])->getUri();

        self::assertSame('/application', $uri->getPath());
    }

    public function test_root_script_and_directory_script_names_strip_nothing(): void
    {
        self::assertSame('/users', $this->request(['REQUEST_URI' => '/users', 'SCRIPT_NAME' => '/index.php'])->getUri()->getPath());
        self::assertSame('/sub/', $this->request(['REQUEST_URI' => '/sub/', 'SCRIPT_NAME' => '/sub/'])->getUri()->getPath());
    }

    public function test_authorization_header_wins(): void
    {
        $request = $this->request([
            'HTTP_AUTHORIZATION' => 'Bearer direct',
            'REDIRECT_HTTP_AUTHORIZATION' => 'Bearer redirected',
        ]);

        self::assertSame('Bearer direct', $request->getHeaderLine('Authorization'));
    }

    public function test_redirected_authorization_is_used_as_a_fallback(): void
    {
        $request = $this->request(['REDIRECT_HTTP_AUTHORIZATION' => 'Bearer redirected']);

        self::assertSame('Bearer redirected', $request->getHeaderLine('Authorization'));
        self::assertFalse($request->hasHeader('Redirect-Http-Authorization'));
    }

    public function test_basic_credentials_become_an_authorization_header(): void
    {
        $request = $this->request(['PHP_AUTH_USER' => 'ada', 'PHP_AUTH_PW' => 'secret']);

        self::assertSame('Basic ' . base64_encode('ada:secret'), $request->getHeaderLine('Authorization'));
    }

    public function test_an_empty_method_is_a_bad_request(): void
    {
        $this->expectException(BadRequestHttpException::class);

        $this->request(['REQUEST_METHOD' => '']);
    }

    public function test_form_fields_are_parsed_only_for_form_posts(): void
    {
        $form = $this->factory->fromArrays(
            ['REQUEST_URI' => '/', 'HTTP_HOST' => 'example.com', 'REQUEST_METHOD' => 'POST', 'CONTENT_TYPE' => 'application/x-www-form-urlencoded'],
            ['q' => '1'],
            ['name' => 'ada'],
        );
        $json = $this->factory->fromArrays(
            ['REQUEST_URI' => '/', 'HTTP_HOST' => 'example.com', 'REQUEST_METHOD' => 'POST', 'CONTENT_TYPE' => 'application/json'],
            [],
            ['name' => 'ada'],
        );

        self::assertSame(['name' => 'ada'], $form->getParsedBody());
        self::assertSame(['q' => '1'], $form->getQueryParams());
        self::assertNull($json->getParsedBody());
    }

    /** @param array<string, mixed> $server */
    private function request(array $server): \Psr\Http\Message\ServerRequestInterface
    {
        return $this->factory->fromArrays($server + ['REQUEST_URI' => '/', 'HTTP_HOST' => 'example.com']);
    }

    /** @param array<string, string> $server */
    private function behind(string $proxies, array $server): \Psr\Http\Message\ServerRequestInterface
    {
        return (new ServerRequestFactory(TrustedProxies::fromString($proxies)))
            ->fromArrays($server + ['REQUEST_URI' => '/', 'HTTP_HOST' => 'example.com']);
    }

    public function test_forwarded_headers_from_an_untrusted_peer_are_ignored(): void
    {
        $request = $this->factory->fromArrays([
            'REQUEST_URI' => '/',
            'HTTP_HOST' => 'example.com',
            'REMOTE_ADDR' => '10.0.0.5',
            'HTTP_X_FORWARDED_PROTO' => 'https',
            'HTTP_X_FORWARDED_FOR' => '1.2.3.4',
        ]);

        self::assertSame('http', $request->getUri()->getScheme());
        self::assertSame('10.0.0.5', $request->getAttribute(ClientIp::ATTRIBUTE));
    }

    public function test_a_trusted_proxy_supplies_the_client_and_the_scheme(): void
    {
        $request = $this->behind('10.0.0.0/8', [
            'REMOTE_ADDR' => '10.0.0.5',
            'HTTP_X_FORWARDED_PROTO' => 'HTTPS, http',
            'HTTP_X_FORWARDED_FOR' => '1.2.3.4',
        ]);

        self::assertSame('https', $request->getUri()->getScheme());
        self::assertSame('1.2.3.4', $request->getAttribute(ClientIp::ATTRIBUTE));
    }

    /** @return iterable<string, array{string, string}> */
    public static function forwardedChains(): iterable
    {
        yield 'spoofed left-most entry' => ['6.6.6.6, 1.2.3.4', '1.2.3.4'];
        yield 'second proxy in the chain' => ['1.2.3.4, 10.0.0.9', '1.2.3.4'];
        yield 'only trusted proxies' => ['10.0.0.7, 10.0.0.9', '10.0.0.7'];
        yield 'an invalid entry voids the header' => ['1.2.3.4, unknown', '10.0.0.5'];
        yield 'IPv4-mapped IPv6 entry' => ['::ffff:1.2.3.4', '1.2.3.4'];
        yield 'IPv6 client' => ['2001:db8::7', '2001:db8::7'];
    }

    #[DataProvider('forwardedChains')]
    public function test_the_client_is_the_right_most_untrusted_forwarded_address(string $header, string $client): void
    {
        $request = $this->behind('10.0.0.0/8', ['REMOTE_ADDR' => '10.0.0.5', 'HTTP_X_FORWARDED_FOR' => $header]);

        self::assertSame($client, $request->getAttribute(ClientIp::ATTRIBUTE));
    }

    public function test_a_dual_stack_peer_address_matches_an_ipv4_proxy_range(): void
    {
        $request = $this->behind('10.0.0.0/8', ['REMOTE_ADDR' => '::ffff:10.0.0.5', 'HTTP_X_FORWARDED_FOR' => '1.2.3.4']);

        self::assertSame('1.2.3.4', $request->getAttribute(ClientIp::ATTRIBUTE));
    }

    public function test_https_from_the_server_is_kept_without_any_proxy(): void
    {
        $request = $this->factory->fromArrays(['REQUEST_URI' => '/', 'HTTP_HOST' => 'example.com', 'HTTPS' => 'on', 'REMOTE_ADDR' => '203.0.113.9']);

        self::assertSame('https', $request->getUri()->getScheme());
        self::assertSame('203.0.113.9', $request->getAttribute(ClientIp::ATTRIBUTE));
    }

    #[BackupGlobals(true)]
    public function test_from_globals_applies_the_trusted_proxies(): void
    {
        $_SERVER = ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/x', 'HTTP_HOST' => 'example.com', 'REMOTE_ADDR' => '10.0.0.5', 'HTTP_X_FORWARDED_FOR' => '1.2.3.4', 'HTTP_X_FORWARDED_PROTO' => 'https'];

        $request = (new ServerRequestFactory(TrustedProxies::fromString('10.0.0.5')))->fromGlobals();

        self::assertSame('https', $request->getUri()->getScheme());
        self::assertSame('1.2.3.4', ClientIp::of($request));
    }
}
