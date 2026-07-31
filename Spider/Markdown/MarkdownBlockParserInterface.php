<?php
namespace Spider\Markdown;

interface MarkdownBlockParserInterface
{
    /**
     * Whether this parser can handle the block starting at the given line.
     * @param string $line
     * @return bool
     */
    public function match($line);

    /**
     * Parse the block.
     * @param array $lines
     * @param int   $startLine
     * @return array [html, linesConsumed]
     */
    public function parse(array $lines, $startLine);
}
