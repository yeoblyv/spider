<?php

declare(strict_types=1);

namespace Tests\Security;

use PHPUnit\Framework\TestCase;
use Spider\Markdown\MarkdownParser;

/**
 * Spider's Markdown engine deliberately deviates from the CommonMark spec on
 * exactly one point: raw HTML (inline tags and HTML blocks) is rendered
 * escaped rather than passed through verbatim, so this parser stays safe to
 * use on untrusted input — {@see \Tests\Unit\Markdown\CommonMarkSpecTest}
 * excludes the two spec sections this affects ("HTML blocks", "Raw HTML")
 * from its strict conformance assertion; this suite covers the deviation
 * itself.
 */
final class MarkdownRawHtmlSecurityTest extends TestCase
{
    public function test_inline_script_tag_is_escaped_not_executed(): void
    {
        $html = (new MarkdownParser())->parse('Click <script>alert(document.cookie)</script> here.');

        self::assertStringNotContainsString('<script>', $html);
        self::assertStringContainsString('&lt;script&gt;', $html);
    }

    public function test_html_block_is_escaped_not_rendered(): void
    {
        $html = (new MarkdownParser())->parse("<div onclick=\"alert(1)\">\ninjected\n</div>");

        self::assertStringNotContainsString('<div onclick', $html);
        self::assertStringContainsString('&lt;div onclick=&quot;alert(1)&quot;&gt;', $html);
    }

    public function test_inline_img_onerror_is_escaped(): void
    {
        $html = (new MarkdownParser())->parse('<img src=x onerror=alert(1)>');

        self::assertStringNotContainsString('<img src=x', $html);
        self::assertStringContainsString('&lt;img', $html);
    }

    public function test_javascript_scheme_link_falls_back_to_plain_text(): void
    {
        $html = (new MarkdownParser())->parse('[click me](javascript:alert(1))');

        self::assertStringNotContainsString('javascript:', $html);
        self::assertStringNotContainsString('<a ', $html);
        self::assertStringContainsString('click me', $html);
    }

    public function test_raw_html_comment_is_escaped(): void
    {
        $html = (new MarkdownParser())->parse('<!-- <script>alert(1)</script> -->');

        self::assertStringNotContainsString('<script>', $html);
    }
}
