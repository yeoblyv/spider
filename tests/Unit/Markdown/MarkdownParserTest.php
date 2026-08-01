<?php

declare(strict_types=1);

namespace Tests\Unit\Markdown;

use PHPUnit\Framework\TestCase;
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
}
