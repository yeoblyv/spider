<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Message;

use PHPUnit\Framework\Attributes\DataProvider;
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

    public function test_user_info_is_percent_encoded(): void
    {
        $uri = (new Uri('http://example.com'))->withUserInfo('foo@bar.com', 'pass#word');

        self::assertSame('foo%40bar.com:pass%23word', $uri->getUserInfo());
        self::assertSame('http://foo%40bar.com:pass%23word@example.com', (string) $uri);
    }

    public function test_already_encoded_user_info_is_not_encoded_twice(): void
    {
        $uri = (new Uri('http://example.com'))->withUserInfo('foo%40bar.com', 'pass%23word');

        self::assertSame('foo%40bar.com:pass%23word', $uri->getUserInfo());
    }

    public function test_a_colon_is_kept_in_the_password_and_encoded_in_the_user(): void
    {
        $uri = (new Uri('http://example.com'))->withUserInfo('a:b', 'c:d');

        self::assertSame('a%3Ab:c:d', $uri->getUserInfo());
    }

    public function test_user_info_from_the_constructor_is_percent_encoded(): void
    {
        $uri = new Uri('http://us"er:pa:s%20s@example.com/');

        self::assertSame('us%22er:pa:s%20s', $uri->getUserInfo());
    }

    public function test_an_empty_password_is_omitted(): void
    {
        self::assertSame('alice', (new Uri('http://example.com'))->withUserInfo('alice', '')->getUserInfo());
    }

    /** @return iterable<string, array{string, string}> */
    public static function validSchemes(): iterable
    {
        yield 'empty' => ['', ''];
        yield 'upper case' => ['HTTPS', 'https'];
        yield 'plus' => ['svn+ssh', 'svn+ssh'];
        yield 'dot, dash and digit' => ['a.b-c1', 'a.b-c1'];
    }

    #[DataProvider('validSchemes')]
    public function test_it_accepts_valid_schemes(string $scheme, string $expected): void
    {
        self::assertSame($expected, (new Uri('//example.com/'))->withScheme($scheme)->getScheme());
    }

    /** @return iterable<string, array{string}> */
    public static function invalidSchemes(): iterable
    {
        yield 'space' => ['ht tp'];
        yield 'leading digit' => ['1http'];
        yield 'digits only' => ['34'];
        yield 'leading plus' => ['+http'];
        yield 'trailing colon' => ['http:'];
        yield 'slash' => ['ht/tp'];
        yield 'trailing newline' => ["http\n"];
        yield 'non-ASCII letter' => ["h\u{00E9}ttp"];
    }

    #[DataProvider('invalidSchemes')]
    public function test_it_rejects_invalid_schemes(string $scheme): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new Uri('http://example.com/'))->withScheme($scheme);
    }

    /** @return iterable<string, array{string, string}> */
    public static function validHosts(): iterable
    {
        yield 'empty' => ['', ''];
        yield 'name is lower-cased' => ['Example.COM', 'example.com'];
        yield 'ipv4' => ['127.0.0.1', '127.0.0.1'];
        yield 'ipv6 loopback' => ['[::1]', '[::1]'];
        yield 'ipv6 is lower-cased' => ['[2001:DB8::1]', '[2001:db8::1]'];
        yield 'ipv4-mapped ipv6' => ['[::ffff:192.0.2.1]', '[::ffff:192.0.2.1]'];
        yield 'unreserved characters' => ['a_b~c-d.e', 'a_b~c-d.e'];
        yield 'sub-delims' => ["a!$&'()*+,;=b", "a!$&'()*+,;=b"];
        yield 'percent-encoded' => ['caf%C3%A9.example', 'caf%c3%a9.example'];
        yield 'zero' => ['0', '0'];
    }

    #[DataProvider('validHosts')]
    public function test_it_accepts_valid_hosts(string $host, string $expected): void
    {
        self::assertSame($expected, (new Uri('http://example.com/'))->withHost($host)->getHost());
    }

    /** @return iterable<string, array{string}> */
    public static function invalidHosts(): iterable
    {
        yield 'slash' => ['evil.com/x'];
        yield 'question mark' => ['evil.com?x'];
        yield 'hash' => ['evil.com#x'];
        yield 'at sign' => ['user@evil.com'];
        yield 'space' => ['a b'];
        yield 'tab' => ["a\tb"];
        yield 'CRLF' => ["evil.com\r\nX-Injected: 1"];
        yield 'port' => ['example.com:80'];
        yield 'bare ipv6' => ['::1'];
        yield 'unclosed bracket' => ['[::1'];
        yield 'invalid ipv6' => ['[zz::1]'];
        yield 'bracketed ipv4' => ['[127.0.0.1]'];
        yield 'ipv6 zone' => ['[fe80::1%25eth0]'];
        yield 'bad percent sequence' => ['ex%zzample.com'];
        yield 'non-ASCII' => ["caf\u{00E9}.example"];
    }

    #[DataProvider('invalidHosts')]
    public function test_it_rejects_invalid_hosts(string $host): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new Uri('http://example.com/'))->withHost($host);
    }

    public function test_the_constructor_rejects_an_invalid_host(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Uri('http://exa mple.com/');
    }

    public function test_get_path_reduces_leading_slashes_and_the_string_form_keeps_them(): void
    {
        $uri = new Uri('http://example.org//valid///path');

        self::assertSame('/valid///path', $uri->getPath());
        self::assertSame('http://example.org//valid///path', (string) $uri);
    }

    public function test_without_an_authority_leading_slashes_are_reduced_in_both_forms(): void
    {
        $uri = (new Uri())->withPath('///evil.example/x');

        self::assertSame('/evil.example/x', $uri->getPath());
        self::assertSame('/evil.example/x', (string) $uri);
    }

    public function test_a_path_of_only_slashes_becomes_the_root(): void
    {
        self::assertSame('/', (new Uri())->withPath('///')->getPath());
    }
}
