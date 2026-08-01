<?php

declare(strict_types=1);

namespace Tests\Unit\Markdown;

use PHPUnit\Framework\TestCase;
use Spider\Markdown\MarkdownHeaderBlockParser;
use Spider\Markdown\MarkdownInlineParser;

final class MarkdownHeaderBlockParserTest extends TestCase
{
    private function parser(): MarkdownHeaderBlockParser
    {
        return new MarkdownHeaderBlockParser(new MarkdownInlineParser());
    }

    public function test_it_renders_the_correct_level_and_an_auto_generated_anchor(): void
    {
        [$html, $consumed] = $this->parser()->parse(['## Getting Started'], 0);

        self::assertSame('<h2 id="getting-started">Getting Started</h2>', $html);
        self::assertSame(1, $consumed);
    }

    public function test_an_explicit_anchor_overrides_the_auto_generated_one(): void
    {
        [$html] = $this->parser()->parse(['### `get(string $id): mixed` {#container-get}'], 0);

        self::assertStringContainsString('id="container-get"', $html);
        self::assertStringNotContainsString('{#container-get}', $html);
        self::assertStringContainsString('<code>get(string $id): mixed</code>', $html);
    }

    public function test_duplicate_headings_get_a_de_duplicated_anchor(): void
    {
        $parser = $this->parser();

        [$first] = $parser->parse(['## Overview'], 0);
        [$second] = $parser->parse(['## Overview'], 0);

        self::assertStringContainsString('id="overview"', $first);
        self::assertStringContainsString('id="overview-1"', $second);
    }

    public function test_reset_clears_anchor_de_duplication_state(): void
    {
        $parser = $this->parser();
        $parser->parse(['## Overview'], 0);

        $parser->reset();
        [$html] = $parser->parse(['## Overview'], 0);

        self::assertStringContainsString('id="overview"', $html);
        self::assertStringNotContainsString('id="overview-1"', $html);
    }
}
