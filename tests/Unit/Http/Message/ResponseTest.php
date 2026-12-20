<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Message;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Spider\Http\Message\Response;

final class ResponseTest extends TestCase
{
    public function test_default_status_is_200_with_an_empty_body(): void
    {
        $response = new Response();

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('OK', $response->getReasonPhrase());
        self::assertSame('', (string)$response->getBody());
    }

    public function test_with_status_sets_a_default_reason_phrase(): void
    {
        $response = (new Response())->withStatus(404);

        self::assertSame(404, $response->getStatusCode());
        self::assertSame('Not Found', $response->getReasonPhrase());
    }

    public function test_with_status_accepts_a_custom_reason_phrase(): void
    {
        $response = (new Response())->withStatus(200, 'Everything Is Fine');

        self::assertSame('Everything Is Fine', $response->getReasonPhrase());
    }

    public function test_with_status_is_immutable(): void
    {
        $original = new Response();
        $changed = $original->withStatus(500);

        self::assertSame(200, $original->getStatusCode());
        self::assertSame(500, $changed->getStatusCode());
    }

    public function test_an_out_of_range_status_code_throws(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Response(999);
    }

    public function test_header_round_trip_is_case_insensitive_and_preserves_original_casing(): void
    {
        $response = (new Response())->withHeader('Content-Type', 'text/plain');

        self::assertTrue($response->hasHeader('content-type'));
        self::assertSame(['text/plain'], $response->getHeader('Content-Type'));
        self::assertSame('text/plain', $response->getHeaderLine('CONTENT-TYPE'));
        self::assertArrayHasKey('Content-Type', $response->getHeaders());
    }

    public function test_with_added_header_appends_rather_than_replaces(): void
    {
        $response = (new Response())
            ->withHeader('X-Tag', 'a')
            ->withAddedHeader('X-Tag', 'b');

        self::assertSame(['a', 'b'], $response->getHeader('X-Tag'));
    }

    public function test_without_header_removes_it(): void
    {
        $response = (new Response())->withHeader('X-Tag', 'a')->withoutHeader('X-Tag');

        self::assertFalse($response->hasHeader('X-Tag'));
    }

    public function test_header_mutation_is_immutable(): void
    {
        $original = new Response();
        $changed = $original->withHeader('X-Tag', 'a');

        self::assertFalse($original->hasHeader('X-Tag'));
        self::assertTrue($changed->hasHeader('X-Tag'));
    }

    #[DataProvider('headerInjectionAttempts')]
    public function test_a_header_value_containing_a_control_character_is_rejected(string $value): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new Response())->withHeader('X-Tag', $value);
    }

    /** @return iterable<string, array{0: string}> */
    public static function headerInjectionAttempts(): iterable
    {
        yield 'embedded CRLF' => ["a\r\nSet-Cookie: evil=1"];
        yield 'bare LF' => ["a\nb"];
        yield 'bare CR' => ["a\rb"];
        yield 'null byte' => ["a\0b"];
        yield 'start of heading' => ["a\x01b"];
        yield 'unit separator' => ["a\x1Fb"];
        yield 'delete' => ["a\x7Fb"];
        yield 'trailing LF' => ["a\n"];
    }

    #[DataProvider('headerInjectionAttempts')]
    public function test_an_added_header_value_containing_a_control_character_is_rejected(string $value): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new Response())->withAddedHeader('X-Tag', ['ok', $value]);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidHeaderNames(): iterable
    {
        yield 'CRLF' => ["X-Tag\r\nX-Evil"];
        yield 'trailing newline' => ["X-Tag\n"];
        yield 'empty' => [''];
        yield 'space' => ['X Tag'];
        yield 'colon' => ['X-Tag:'];
    }

    #[DataProvider('invalidHeaderNames')]
    public function test_an_invalid_header_name_is_rejected(string $name): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new Response())->withHeader($name, 'a');
    }

    /** @return iterable<string, array{string, string}> */
    public static function headerValuesWithWhitespace(): iterable
    {
        yield 'spaces around' => [' v ', 'v'];
        yield 'tabs around' => ["\tv\t", 'v'];
        yield 'inner whitespace kept' => ["a \t b", "a \t b"];
        yield 'only whitespace' => [" \t ", ''];
        yield 'obs-text kept' => ["caf\xC3\xA9", "caf\xC3\xA9"];
    }

    #[DataProvider('headerValuesWithWhitespace')]
    public function test_header_values_lose_surrounding_whitespace(string $value, string $stored): void
    {
        $response = (new Response())->withHeader('X-Tag', $value)->withAddedHeader('X-Tag', [$value]);

        self::assertSame([$stored, $stored], $response->getHeader('X-Tag'));
    }

    /** @return iterable<string, array{mixed}> */
    public static function nonStringHeaderValues(): iterable
    {
        yield 'integer' => [1];
        yield 'false' => [false];
        yield 'null' => [null];
        yield 'object' => [new \stdClass()];
        yield 'empty array' => [[]];
        yield 'array with an integer' => [['a', 1]];
        yield 'nested array' => [[['a']]];
    }

    #[DataProvider('nonStringHeaderValues')]
    public function test_a_header_value_that_is_not_a_string_is_an_invalid_argument(mixed $value): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new Response())->withHeader('X-Tag', $value);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidReasonPhrases(): iterable
    {
        yield 'CRLF' => ["OK\r\nX-Injected: 1"];
        yield 'bare LF' => ["OK\n"];
        yield 'bare CR' => ["OK\r"];
        yield 'null byte' => ["OK\0"];
        yield 'delete' => ["OK\x7F"];
    }

    #[DataProvider('invalidReasonPhrases')]
    public function test_a_reason_phrase_with_control_characters_is_rejected(string $phrase): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new Response())->withStatus(200, $phrase);
    }

    public function test_a_reason_phrase_may_contain_spaces_and_tabs(): void
    {
        self::assertSame("All\tGood Here", (new Response())->withStatus(200, "All\tGood Here")->getReasonPhrase());
    }
}
