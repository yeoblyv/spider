<?php

declare(strict_types=1);

namespace Tests\Unit\Markdown;

use PHPUnit\Framework\TestCase;
use Spider\Markdown\Block\BlockParser;
use Spider\Markdown\MarkdownLimitException;
use Spider\Markdown\MarkdownParser;

final class MarkdownParserTest extends TestCase
{
    public function test_it_renders_headers_paragraphs_and_lists(): void
    {
        $html = (new MarkdownParser())->parse("# Title\n\nA paragraph.\n\n- one\n- two");

        self::assertStringContainsString('<h1 id="title">Title</h1>', $html);
        self::assertStringContainsString('A paragraph.', $html);
        self::assertStringContainsString('<li>one</li>', $html);
    }

    /**
     * Regression: MarkdownHeaderBlockParser's anchor de-duplication state
     * lives on an instance reused across every parse() call (one
     * MarkdownParser instance renders many documents, e.g. a whole docs/
     * tree) — without resetting it per document, an "## Overview" heading
     * in document two would incorrectly collide with document one's and
     * come out as "#overview-1" instead of "#overview".
     */
    public function test_anchor_state_does_not_leak_between_separate_parse_calls(): void
    {
        $parser = new MarkdownParser();

        $parser->parse('## Overview');
        $secondDocument = $parser->parse('## Overview');

        self::assertStringContainsString('id="overview"', $secondDocument);
        self::assertStringNotContainsString('id="overview-1"', $secondDocument);
    }

    public function test_input_longer_than_the_configured_limit_throws(): void
    {
        $parser = new MarkdownParser(maxInputBytes: 10);

        self::assertSame('<p>0123456789</p>', $parser->parse('0123456789'));

        $this->expectException(MarkdownLimitException::class);
        $this->expectExceptionMessage('Markdown input is 11 bytes, more than the 10-byte limit.');
        $parser->parse('0123456789a');
    }

    public function test_the_size_limit_counts_bytes_not_characters(): void
    {
        $this->expectException(MarkdownLimitException::class);

        (new MarkdownParser(maxInputBytes: 5))->parse('ééé');
    }

    public function test_block_quotes_deeper_than_the_limit_stay_as_text(): void
    {
        $html = (new MarkdownParser(maxNestingDepth: 2))->parse('> > > deep');

        self::assertSame("<blockquote>\n<blockquote>\n<p>&gt; deep</p>\n</blockquote>\n</blockquote>", $html);
    }

    public function test_list_items_deeper_than_the_limit_stay_as_text(): void
    {
        $html = (new MarkdownParser(maxNestingDepth: 2))->parse('- - - deep');

        self::assertSame("<ul>\n<li><ul>\n<li>- deep</li>\n</ul>\n</li>\n</ul>", $html);
    }

    public function test_a_marker_at_the_limit_continues_the_paragraph(): void
    {
        $html = (new MarkdownParser(maxNestingDepth: 1))->parse("> first\n> > second");

        self::assertSame("<blockquote>\n<p>first\n&gt; second</p>\n</blockquote>", $html);
    }

    public function test_nesting_within_the_default_limit_is_unchanged(): void
    {
        $markdown = str_repeat('> ', MarkdownParser::DEFAULT_MAX_NESTING_DEPTH) . 'a';
        $html = (new MarkdownParser())->parse($markdown);

        self::assertSame(MarkdownParser::DEFAULT_MAX_NESTING_DEPTH, substr_count($html, '<blockquote>'));
        self::assertStringContainsString('<p>a</p>', $html);
    }

    public function test_invalid_limits_are_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new MarkdownParser(maxInputBytes: 0);
    }

    public function test_an_invalid_nesting_depth_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new BlockParser(0);
    }

    public function test_invalid_utf8_is_replaced_with_the_replacement_character(): void
    {
        self::assertSame("<p>a\u{FFFD}b</p>", (new MarkdownParser())->parse("a\xFFb"));
    }

    public function test_a_link_label_may_hold_999_characters_but_no_more(): void
    {
        $parser = new MarkdownParser();
        $label = str_repeat('a', 999);
        $tooLong = str_repeat('b', 1000);

        self::assertStringContainsString('<a href="/ok">', $parser->parse("[{$label}]\n\n[{$label}]: /ok"));
        self::assertStringNotContainsString('<a href', $parser->parse("[{$tooLong}]\n\n[{$tooLong}]: /no"));
    }

    public function test_link_destinations_nest_parentheses_at_most_32_deep(): void
    {
        $parser = new MarkdownParser();
        $nested = static fn (int $depth): string => str_repeat('(', $depth) . 'x' . str_repeat(')', $depth);

        self::assertStringContainsString('<a href="' . $nested(32) . '">', $parser->parse('[a](' . $nested(32) . ')'));
        self::assertStringNotContainsString('<a href', $parser->parse('[a](' . $nested(33) . ')'));
    }

    public function test_a_link_inside_link_text_leaves_the_outer_brackets_literal(): void
    {
        self::assertSame(
            '<p>[outer <a href="/inner">inner</a>](/outer)</p>',
            (new MarkdownParser())->parse('[outer [inner](/inner)](/outer)'),
        );
    }

    public function test_an_unmatched_backtick_run_does_not_hide_a_later_code_span(): void
    {
        self::assertSame(
            '<p>``` open and <code>code</code> later</p>',
            (new MarkdownParser())->parse('``` open and `code` later'),
        );
    }
}
