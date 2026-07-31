<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Message;

use PHPUnit\Framework\TestCase;
use Spider\Http\Message\Uri;

final class UriTest extends TestCase
{
    public function test_it_parses_every_component_of_a_full_uri(): void
    {
        $uri = new Uri('https://user:pass@example.com:8443/a/b?x=1&y=2#frag');

        self::assertSame('https', $uri->getScheme());
        self::assertSame('user:pass', $uri->getUserInfo());
        self::assertSame('example.com', $uri->getHost());
        self::assertSame(8443, $uri->getPort());
        self::assertSame('/a/b', $uri->getPath());
        self::assertSame('x=1&y=2', $uri->getQuery());
        self::assertSame('frag', $uri->getFragment());
        self::assertSame('user:pass@example.com:8443', $uri->getAuthority());
    }

    public function test_it_lowercases_scheme_and_host(): void
    {
        $uri = new Uri('HTTP://Example.COM/Path');

        self::assertSame('http', $uri->getScheme());
        self::assertSame('example.com', $uri->getHost());
        self::assertSame('/Path', $uri->getPath(), 'Path casing must be preserved.');
    }

    public function test_standard_port_is_omitted_from_port_and_authority(): void
    {
        $uri = new Uri('http://example.com:80/');

        self::assertNull($uri->getPort());
        self::assertSame('example.com', $uri->getAuthority());
    }

    public function test_non_standard_port_is_reported(): void
    {
        $uri = new Uri('http://example.com:8080/');

        self::assertSame(8080, $uri->getPort());
        self::assertSame('example.com:8080', $uri->getAuthority());
    }

    public function test_with_methods_return_a_new_instance_and_leave_the_original_unchanged(): void
    {
        $original = new Uri('http://example.com/');
        $changed = $original->withHost('other.example');

        self::assertSame('example.com', $original->getHost());
        self::assertSame('other.example', $changed->getHost());
        self::assertNotSame($original, $changed);
    }

    public function test_with_port_switching_to_the_standard_port_for_the_scheme_omits_it(): void
    {
        $uri = (new Uri('http://example.com:8080/'))->withPort(80);

        self::assertNull($uri->getPort());
    }

    public function test_with_port_rejects_an_out_of_range_port(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new Uri('http://example.com/'))->withPort(70000);
    }

    public function test_with_user_info_including_a_password(): void
    {
        $uri = (new Uri('http://example.com/'))->withUserInfo('alice', 'secret');

        self::assertSame('alice:secret', $uri->getUserInfo());
        self::assertSame('alice:secret@example.com', $uri->getAuthority());
    }

    public function test_path_query_and_fragment_are_percent_encoded_without_double_encoding(): void
    {
        $uri = (new Uri())
            ->withPath('/a b/c')
            ->withQuery('q=a b')
            ->withFragment('a b');

        self::assertSame('/a%20b/c', $uri->getPath());
        self::assertSame('q=a%20b', $uri->getQuery());
        self::assertSame('a%20b', $uri->getFragment());

        // An already-encoded sequence must survive unchanged, not become %2520.
        $already = (new Uri())->withPath('/a%20b');
        self::assertSame('/a%20b', $already->getPath());
    }

    public function test_to_string_reassembles_the_uri(): void
    {
        $uri = new Uri('https://example.com:8443/a/b?x=1#frag');

        self::assertSame('https://example.com:8443/a/b?x=1#frag', (string)$uri);
    }

    public function test_to_string_of_a_relative_uri_has_no_authority_prefix(): void
    {
        $uri = (new Uri())->withPath('/only/path');

        self::assertSame('/only/path', (string)$uri);
    }

    public function test_an_unparsable_uri_throws(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Uri('http://example.com:abc/');
    }
}
