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
 * test suite (see `tests/Unit/Markdown/CommonMarkSpecTest.php`), with two
 * intentional, documented deviations:
 *
 * - raw HTML (blocks and inline tags) is rendered escaped rather than passed
 *   through;
 * - block quotes and list items nest at most $maxNestingDepth levels deep;
 *   a deeper marker stays in the text as paragraph content.
 *
 * GFM tables and strikethrough are supported as extensions.
 *
 * Safe to use on untrusted input within its limits: input longer than
 * $maxInputBytes is rejected with {@see MarkdownLimitException} before any
 * parsing, and parsing time grows linearly with the input. At the default
 * limits, the adversarial inputs in
 * `tests/Security/MarkdownDenialOfServiceTest.php` each parse in well under a
 * second and peak below 100 MB of memory, so they fit `memory_limit=128M`.
 * Invalid UTF-8 sequences are replaced with U+FFFD before parsing.
 */
class MarkdownParser implements MarkdownParserInterface
{
    /** Default for the $maxInputBytes constructor option: 256 KiB. */
    public const DEFAULT_MAX_INPUT_BYTES = 262_144;

    /** Default for the $maxNestingDepth constructor option. */
    public const DEFAULT_MAX_NESTING_DEPTH = BlockParser::DEFAULT_MAX_NESTING_DEPTH;

    private BlockParser $blockParser;

    /**
     * @param int $maxInputBytes Largest input, in bytes, that parse() accepts.
     * @param int $maxNestingDepth How many block quotes and list items may enclose one another.
     *
     * @since 1.0.0 The $maxInputBytes and $maxNestingDepth options.
     */
    public function __construct(
        private readonly int $maxInputBytes = self::DEFAULT_MAX_INPUT_BYTES,
        int $maxNestingDepth = self::DEFAULT_MAX_NESTING_DEPTH,
    ) {
        if ($maxInputBytes < 1) {
            throw new \InvalidArgumentException('The maximum input size must be at least 1 byte.');
        }
        $this->blockParser = new BlockParser($maxNestingDepth);
    }

    /** @throws MarkdownLimitException When $markdown is longer than $maxInputBytes. */
    public function parse(string $markdown): string
    {
        $length = strlen($markdown);
        if ($length > $this->maxInputBytes) {
            throw new MarkdownLimitException(sprintf(
                'Markdown input is %d bytes, more than the %d-byte limit.',
                $length,
                $this->maxInputBytes,
            ));
        }

        $document = $this->blockParser->parse(Utf8::prepare($markdown));
        $renderer = new HtmlRenderer($this->blockParser->references());

        return rtrim($renderer->render($document), "\n");
    }
}
