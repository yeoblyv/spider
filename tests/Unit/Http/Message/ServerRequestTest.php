<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Message;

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
}
