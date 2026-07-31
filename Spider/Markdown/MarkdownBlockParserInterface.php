<?php

declare(strict_types=1);

namespace Spider\Markdown;

interface MarkdownBlockParserInterface
{
    /** Whether this parser can handle the block starting at the given line. */
    public function match(string $line): bool;

    /**
     * Parse the block.
     *
     * @param string[] $lines
     * @return array{0: string|null, 1: int} [html, linesConsumed]
     */
    public function parse(array $lines, int $startLine): array;
}
