<?php

declare(strict_types=1);

namespace Tests\Unit\Markdown;

use PHPUnit\Framework\TestCase;
use Spider\Markdown\Inline\InlineParser;

final class MarkdownInlineParserTest extends TestCase
{
    private function parser(): InlineParser
    {
        return new InlineParser();
    }

    public function test_raw_html_is_escaped(): void
    {
        self::assertSame('&lt;script&gt;alert(1)&lt;/script&gt;', $this->parser()->parse('<script>alert(1)</script>'));
    }

    public function test_bold_and_italic(): void
    {
        self::assertSame('<strong>bold</strong>', $this->parser()->parse('**bold**'));
        self::assertSame('<em>italic</em>', $this->parser()->parse('*italic*'));
        // Matches the CommonMark spec's own example 467 for "***foo***": em is
        // the outer element, strong the inner one.
        self::assertSame('<em><strong>both</strong></em>', $this->parser()->parse('***both***'));
        self::assertSame('<del>gone</del>', $this->parser()->parse('~~gone~~'));
    }

    public function test_inline_code_is_wrapped_and_escaped(): void
    {
        self::assertSame('<code>a &lt; b</code>', $this->parser()->parse('`a < b`'));
    }

    /** Regression: a code span's content was escaped twice (once up front, once by the inline-code handler), so "<" rendered as the literal text "&lt;" instead of an actual "<" character. */
    public function test_inline_code_containing_generics_is_not_double_escaped(): void
    {
        $result = $this->parser()->parse('`array<class-string, list<int>>`');

        self::assertSame('<code>array&lt;class-string, list&lt;int&gt;&gt;</code>', $result);
        self::assertStringNotContainsString('&amp;lt;', $result);
    }

    /** Regression: a later bold/italic pass re-scanned already-rendered code-span content, so literal underscores inside it (e.g. Python's dunder methods) were consumed as emphasis markers instead of staying literal. */
    public function test_underscores_inside_inline_code_are_not_treated_as_emphasis(): void
    {
        self::assertSame('<code>__construct</code>', $this->parser()->parse('`__construct`'));
        self::assertSame(
            'See <code>__construct</code> and <code>__destruct</code>.',
            $this->parser()->parse('See `__construct` and `__destruct`.')
        );
    }

    public function test_a_link_with_an_allowed_scheme(): void
    {
        self::assertSame(
            '<a href="https://example.com">Example</a>',
            $this->parser()->parse('[Example](https://example.com)')
        );
    }

    public function test_a_relative_link_is_allowed(): void
    {
        self::assertSame('<a href="./kernel.md">Kernel</a>', $this->parser()->parse('[Kernel](./kernel.md)'));
    }

    public function test_a_javascript_url_falls_back_to_the_bare_label(): void
    {
        self::assertSame('click me', $this->parser()->parse('[click me](javascript:doEvil)'));
    }

    public function test_an_image_with_a_disallowed_data_uri_falls_back_to_alt_text(): void
    {
        self::assertSame('logo', $this->parser()->parse('![logo](data:text/html;base64,AAAA)'));
    }

    public function test_an_image_with_an_allowed_data_image_uri_is_rendered(): void
    {
        $result = $this->parser()->parse('![dot](data:image/png;base64,AAAA)');

        self::assertStringStartsWith('<img src="data:image/png;base64,AAAA" alt="dot"', $result);
    }
}
