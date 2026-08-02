<?php

declare(strict_types=1);

namespace Spider\Markdown;

use Spider\Markdown\Block\BlockParser;

/**
 * Converts Markdown source to HTML: {@see BlockParser} builds the block
 * structure (also collecting link reference definitions), then
 * {@see HtmlRenderer} walks it, parsing each leaf block's inline content.
 *
 * Targets the CommonMark 0.31.2 spec, verified against its own ~650-example
 * test suite (see `tests/Markdown/CommonMarkSpecTest.php`) — with one
 * intentional, documented deviation: raw HTML (blocks and inline tags) is
 * rendered escaped rather than passed through, so this parser stays safe to
 * use on untrusted input. GFM tables are supported as an extension.
 */
class MarkdownParser implements MarkdownParserInterface
{
    private BlockParser $blockParser;

    public function __construct()
    {
        $this->blockParser = new BlockParser();
    }

    public function parse(string $markdown): string
    {
        $document = $this->blockParser->parse($markdown);
        $renderer = new HtmlRenderer($this->blockParser->references());

        return rtrim($renderer->render($document), "\n");
    }
}
