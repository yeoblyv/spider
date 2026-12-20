<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Factory;

use PHPUnit\Framework\Attributes\BackupGlobals;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\UploadedFileInterface;
use Spider\Http\ClientIp;
use Spider\Http\Exception\BadRequestHttpException;
use Spider\Http\Factory\ServerRequestFactory;
use Spider\Http\TrustedProxies;
use Spider\Http\TrustedUpstream;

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

    /** @return iterable<string, array{string, string}> */
    public static function unusualButValidPaths(): iterable
    {
        yield 'leading double slash' => ['//admin/secret', '/admin/secret'];
        yield 'triple slash' => ['///x', '/x'];
        yield 'inner double slash' => ['/a//b', '/a//b'];
        yield 'dot segments' => ['/a/../b', '/a/../b'];
        yield 'colon in segment' => ['/time/12:30', '/time/12:30'];
        yield 'colon in middle segment' => ['/a/1:2/', '/a/1:2/'];
        yield 'colon after name' => ['/user:123', '/user:123'];
        yield 'port-like suffix' => ['/a:65536', '/a:65536'];
    }

    #[DataProvider('unusualButValidPaths')]
    public function test_it_keeps_unusual_paths_verbatim(string $target, string $path): void
    {
        $uri = $this->request(['REQUEST_URI' => $target])->getUri();

        self::assertSame('http://example.com' . $target, (string) $uri);
        self::assertSame($path, $uri->getPath(), 'getPath() reduces only the leading slashes.');
    }

    public function test_it_accepts_an_absolute_form_target(): void
    {
        $uri = $this->request(['REQUEST_URI' => 'http://example.com/api/x?y=1', 'HTTP_HOST' => 'other.test'])->getUri();

        self::assertSame('/api/x', $uri->getPath());
        self::assertSame('y=1', $uri->getQuery());
        self::assertSame('example.com', $uri->getHost());
    }

    public function test_an_absolute_form_target_wins_over_a_conflicting_host_field(): void
    {
        $request = $this->request(['REQUEST_URI' => 'http://example.com/api/x', 'HTTP_HOST' => 'evil.test', 'SERVER_PORT' => '8080']);

        self::assertSame('example.com', $request->getUri()->getHost());
        self::assertNull($request->getUri()->getPort(), 'An authority without a port uses the default, not SERVER_PORT.');
        self::assertSame(['example.com'], $request->getHeader('Host'));
        self::assertSame('Host', array_key_first($request->getHeaders()));
    }

    public function test_an_absolute_form_port_is_kept(): void
    {
        $request = $this->request(['REQUEST_URI' => 'http://example.com:8443/x', 'HTTP_HOST' => 'evil.test:9999']);

        self::assertSame(8443, $request->getUri()->getPort());
        self::assertSame('example.com:8443', $request->getHeaderLine('Host'));
    }

    public function test_an_origin_form_target_keeps_the_host_field_and_server_port(): void
    {
        $request = $this->request(['REQUEST_URI' => '/x', 'HTTP_HOST' => 'app.test', 'SERVER_PORT' => '8080']);

        self::assertSame('app.test', $request->getUri()->getHost());
        self::assertSame(8080, $request->getUri()->getPort());
        self::assertSame('app.test', $request->getHeaderLine('Host'));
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
        yield 'space' => ['a b'];
        yield 'path' => ['evil.com/x'];
        yield 'query' => ['evil.com?x'];
        yield 'fragment' => ['evil.com#x'];
        yield 'user info' => ['user@evil.com'];
        yield 'CRLF' => ["evil.com\r\nX-Injected: 1"];
        yield 'trailing newline' => ["evil.com\n"];
        yield 'percent sign' => ['evil%2ecom'];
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

    /** @return iterable<string, array{string}> */
    public static function malformedMethods(): iterable
    {
        yield 'empty' => [''];
        yield 'space' => ['GE T'];
        yield 'CRLF' => ["GET\r\nX-Injected: 1"];
        yield 'trailing newline' => ["GET\n"];
        yield 'parenthesis' => ['(GET)'];
    }

    #[DataProvider('malformedMethods')]
    public function test_a_malformed_method_is_a_bad_request(string $method): void
    {
        $this->expectException(BadRequestHttpException::class);

        $this->request(['REQUEST_METHOD' => $method]);
    }

    /** @return iterable<string, array{string}> */
    public static function malformedHeaderValues(): iterable
    {
        yield 'start of heading' => ["a\x01b"];
        yield 'escape' => ["a\x1B[31mb"];
        yield 'delete' => ["a\x7Fb"];
    }

    #[DataProvider('malformedHeaderValues')]
    public function test_a_header_value_with_control_characters_is_a_bad_request(string $value): void
    {
        $this->expectException(BadRequestHttpException::class);

        $this->request(['HTTP_X_TEST' => $value]);
    }

    public function test_header_values_lose_surrounding_whitespace(): void
    {
        self::assertSame('v', $this->request(['HTTP_X_TEST' => " \tv \t"])->getHeaderLine('X-Test'));
    }

    public function test_the_host_header_comes_first_and_follows_the_received_value(): void
    {
        $request = $this->request(['HTTP_ACCEPT' => 'text/plain', 'HTTP_HOST' => 'example.com:8080']);

        self::assertSame('Host', array_key_first($request->getHeaders()));
        self::assertSame('example.com:8080', $request->getHeaderLine('Host'));
    }

    public function test_without_a_host_header_the_host_comes_from_the_server_name(): void
    {
        $request = $this->factory->fromArrays(['REQUEST_URI' => '/', 'SERVER_NAME' => 'example.com', 'SERVER_PORT' => '8080']);

        self::assertSame('example.com:8080', $request->getHeaderLine('Host'));
    }

    /** @return iterable<string, array{mixed, string}> */
    public static function serverProtocols(): iterable
    {
        yield 'HTTP/1.0' => ['HTTP/1.0', '1.0'];
        yield 'HTTP/1.1' => ['HTTP/1.1', '1.1'];
        yield 'HTTP/2.0' => ['HTTP/2.0', '2.0'];
        yield 'HTTP/2' => ['HTTP/2', '2'];
        yield 'HTTP/3' => ['HTTP/3', '3'];
        yield 'missing' => [null, '1.1'];
        yield 'not a string' => [10, '1.1'];
        yield 'empty' => ['', '1.1'];
        yield 'lower case' => ['http/1.0', '1.1'];
        yield 'no version' => ['HTTP/', '1.1'];
        yield 'not a number' => ['HTTP/x.y', '1.1'];
        yield 'trailing space' => ['HTTP/1.0 ', '1.1'];
        yield 'trailing newline' => ["HTTP/1.0\n", '1.1'];
        yield 'included request' => ['INCLUDED', '1.1'];
    }

    #[DataProvider('serverProtocols')]
    public function test_the_protocol_version_comes_from_server_protocol(mixed $protocol, string $version): void
    {
        $server = $protocol === null ? [] : ['SERVER_PROTOCOL' => $protocol];

        self::assertSame($version, $this->request($server)->getProtocolVersion());
    }

    #[BackupGlobals(true)]
    public function test_from_globals_reports_the_protocol_version(): void
    {
        $_SERVER = ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/', 'HTTP_HOST' => 'example.com', 'SERVER_PROTOCOL' => 'HTTP/1.0'];

        self::assertSame('1.0', $this->factory->fromGlobals()->getProtocolVersion());
    }

    #[BackupGlobals(true)]
    public function test_from_globals_rejects_a_malformed_method_as_a_bad_request(): void
    {
        $_SERVER = ['REQUEST_METHOD' => 'GE T', 'REQUEST_URI' => '/', 'HTTP_HOST' => 'example.com'];

        $this->expectException(BadRequestHttpException::class);

        $this->factory->fromGlobals();
    }

    public function test_uploaded_files_are_normalized_including_failed_uploads(): void
    {
        $request = $this->factory->fromArrays(['REQUEST_URI' => '/', 'HTTP_HOST' => 'example.com'], files: [
            'avatar' => ['tmp_name' => '', 'size' => 0, 'error' => UPLOAD_ERR_NO_FILE, 'name' => '', 'type' => ''],
            'docs' => [
                'tmp_name' => ['a' => '/tmp/php-upload-a', 'b' => ''],
                'size' => ['a' => 3, 'b' => 0],
                'error' => ['a' => UPLOAD_ERR_OK, 'b' => UPLOAD_ERR_INI_SIZE],
                'name' => ['a' => 'a.txt', 'b' => 'b.txt'],
                'type' => ['a' => 'text/plain', 'b' => 'text/plain'],
            ],
            'nested' => [
                'tmp_name' => ['x' => ['y' => '']],
                'error' => ['x' => ['y' => UPLOAD_ERR_PARTIAL]],
            ],
        ]);

        $files = $request->getUploadedFiles();
        self::assertInstanceOf(UploadedFileInterface::class, $files['avatar']);
        self::assertSame(UPLOAD_ERR_NO_FILE, $files['avatar']->getError());
        self::assertIsArray($files['docs']);
        self::assertInstanceOf(UploadedFileInterface::class, $files['docs']['a']);
        self::assertSame(UPLOAD_ERR_OK, $files['docs']['a']->getError());
        self::assertSame('a.txt', $files['docs']['a']->getClientFilename());
        self::assertInstanceOf(UploadedFileInterface::class, $files['docs']['b']);
        self::assertSame(UPLOAD_ERR_INI_SIZE, $files['docs']['b']->getError());
        self::assertIsArray($files['nested']);
        self::assertIsArray($files['nested']['x']);
        self::assertInstanceOf(UploadedFileInterface::class, $files['nested']['x']['y']);
        self::assertSame(UPLOAD_ERR_PARTIAL, $files['nested']['x']['y']->getError());

        $this->expectException(\RuntimeException::class);
        $files['avatar']->getStream();
    }

    public function test_an_unknown_upload_error_code_is_a_bad_request(): void
    {
        $this->expectException(BadRequestHttpException::class);

        $this->factory->fromArrays(['REQUEST_URI' => '/', 'HTTP_HOST' => 'example.com'], files: [
            'avatar' => ['tmp_name' => '', 'size' => 0, 'error' => 99],
        ]);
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

    public function test_a_request_from_a_trusted_proxy_is_marked_as_such(): void
    {
        self::assertTrue(TrustedUpstream::of($this->behind('10.0.0.0/8', ['REMOTE_ADDR' => '10.0.0.5'])));
        self::assertFalse(TrustedUpstream::of($this->behind('10.0.0.0/8', ['REMOTE_ADDR' => '192.0.2.7'])));
        self::assertFalse(TrustedUpstream::of($this->behind('', ['REMOTE_ADDR' => '10.0.0.5'])));
        self::assertFalse(TrustedUpstream::of($this->behind('10.0.0.0/8', [])));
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
