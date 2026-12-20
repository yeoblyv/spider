<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Message;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Spider\Http\Message\ServerRequest;
use Spider\Http\Message\Uri;

final class ServerRequestTest extends TestCase
{
    private function request(string $uri = 'http://example.com/'): ServerRequest
    {
        return new ServerRequest('GET', new Uri($uri));
    }

    public function test_get_method_and_uri(): void
    {
        $request = $this->request('https://example.com/path');

        self::assertSame('GET', $request->getMethod());
        self::assertSame('https://example.com/path', (string)$request->getUri());
    }

    public function test_with_method_is_immutable(): void
    {
        $original = $this->request();
        $changed = $original->withMethod('POST');

        self::assertSame('GET', $original->getMethod());
        self::assertSame('POST', $changed->getMethod());
    }

    public function test_an_empty_method_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ServerRequest('', new Uri('/'));
    }

    public function test_request_target_defaults_to_the_uri_path_and_query(): void
    {
        $request = $this->request('http://example.com/a/b?x=1');

        self::assertSame('/a/b?x=1', $request->getRequestTarget());
    }

    public function test_request_target_defaults_to_a_single_slash_for_an_empty_path(): void
    {
        $request = $this->request('http://example.com');

        self::assertSame('/', $request->getRequestTarget());
    }

    public function test_query_params_round_trip(): void
    {
        $request = $this->request()->withQueryParams(['q' => 'spider']);

        self::assertSame(['q' => 'spider'], $request->getQueryParams());
    }

    public function test_attributes_round_trip_and_support_a_default(): void
    {
        $request = $this->request()->withAttribute('route.id', 42);

        self::assertSame(42, $request->getAttribute('route.id'));
        self::assertSame('fallback', $request->getAttribute('missing', 'fallback'));

        $without = $request->withoutAttribute('route.id');
        self::assertNull($without->getAttribute('route.id'));
    }

    public function test_with_uri_updates_the_host_header_by_default(): void
    {
        $request = $this->request('http://old.example/')->withUri(new Uri('http://new.example/'));

        self::assertSame('new.example', $request->getHeaderLine('Host'));
    }

    public function test_with_uri_preserves_an_existing_host_header_when_asked(): void
    {
        $request = $this->request('http://old.example/')
            ->withHeader('Host', 'pinned.example')
            ->withUri(new Uri('http://new.example/'), preserveHost: true);

        self::assertSame('pinned.example', $request->getHeaderLine('Host'));
    }

    public function test_parsed_body_accepts_array_object_or_null(): void
    {
        $request = $this->request();

        self::assertSame(['a' => 1], $request->withParsedBody(['a' => 1])->getParsedBody());
        self::assertNull($request->withParsedBody(null)->getParsedBody());
    }

    public function test_parsed_body_rejects_a_scalar(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->request()->withParsedBody($this->opaque('not allowed'));
    }

    /**
     * Returns $value through a declared-mixed boundary so PHPStan cannot
     * statically narrow it back to its literal type — needed to exercise a
     * runtime type guard without passing a statically-known-wrong argument.
     */
    private function opaque(mixed $value): mixed
    {
        return $value;
    }

    public function test_server_and_cookie_params_round_trip(): void
    {
        $request = new ServerRequest('GET', new Uri('/'), null, ['REMOTE_ADDR' => '127.0.0.1']);
        $request = $request->withCookieParams(['session' => 'abc']);

        self::assertSame(['REMOTE_ADDR' => '127.0.0.1'], $request->getServerParams());
        self::assertSame(['session' => 'abc'], $request->getCookieParams());
    }

    public function test_the_host_header_is_taken_from_the_uri_with_its_port(): void
    {
        $request = $this->request('http://example.com:8080/x');

        self::assertSame(['Host' => ['example.com:8080']], $request->getHeaders());
    }

    public function test_the_host_header_omits_the_standard_port(): void
    {
        self::assertSame('example.com', $this->request('http://example.com:80/x')->getHeaderLine('Host'));
        self::assertSame('[::1]:8443', $this->request('https://[::1]:8443/')->getHeaderLine('Host'));
    }

    public function test_a_uri_without_a_host_sets_no_host_header(): void
    {
        self::assertFalse((new ServerRequest('GET', new Uri('/x')))->hasHeader('Host'));
    }

    public function test_the_host_header_comes_first(): void
    {
        $request = $this->request('http://example.com/')->withHeader('Accept', 'text/plain');

        self::assertSame(['Host', 'Accept'], array_keys($request->getHeaders()));
    }

    public function test_with_uri_moves_the_new_host_header_to_the_front(): void
    {
        $request = (new ServerRequest('GET', new Uri('/')))
            ->withHeader('Accept', 'text/plain')
            ->withUri(new Uri('http://new.example:8080/'));

        self::assertSame(['Host', 'Accept'], array_keys($request->getHeaders()));
        self::assertSame('new.example:8080', $request->getHeaderLine('Host'));
    }

    public function test_an_attribute_set_to_null_is_returned_instead_of_the_default(): void
    {
        $request = $this->request()->withAttribute('user', null);

        self::assertNull($request->getAttribute('user', 'default'));
        self::assertSame('default', $request->withoutAttribute('user')->getAttribute('user', 'default'));
    }

    public function test_the_request_target_reduces_leading_slashes_of_the_path(): void
    {
        $request = $this->request('http://example.org//valid///path?x=1');

        self::assertSame('/valid///path?x=1', $request->getRequestTarget());
    }

    /** @return iterable<string, array{string}> */
    public static function validMethods(): iterable
    {
        yield 'upper case' => ['GET'];
        yield 'lower case is kept' => ['get'];
        yield 'extension method' => ['PROPFIND'];
        yield 'dash' => ['M-SEARCH'];
        yield 'token symbols' => ["!#$%&'*+.^_`|~"];
    }

    #[DataProvider('validMethods')]
    public function test_it_accepts_token_methods(string $method): void
    {
        self::assertSame($method, $this->request()->withMethod($method)->getMethod());
    }

    /** @return iterable<string, array{string}> */
    public static function invalidMethods(): iterable
    {
        yield 'empty' => [''];
        yield 'space' => ['GE T'];
        yield 'CRLF' => ["GET\r\nX-Injected: 1"];
        yield 'trailing newline' => ["GET\n"];
        yield 'parenthesis' => ['(GET)'];
        yield 'slash' => ['GET/'];
        yield 'non-ASCII' => ["G\u{00C9}T"];
    }

    #[DataProvider('invalidMethods')]
    public function test_with_method_rejects_a_method_that_is_not_a_token(string $method): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->request()->withMethod($method);
    }

    #[DataProvider('invalidMethods')]
    public function test_the_constructor_rejects_a_method_that_is_not_a_token(string $method): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ServerRequest($method, new Uri('/'));
    }
}
