<?php

declare(strict_types=1);

namespace Spider\Markdown;

interface MarkdownParserInterface
{
    /**
     * Convert Markdown source into HTML.
     *
     * @throws MarkdownLimitException When the input exceeds the parser's size limit.
     */
    public function parse(string $markdown): string;
}
