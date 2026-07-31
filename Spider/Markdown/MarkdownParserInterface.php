<?php
namespace Spider\Markdown;

interface MarkdownParserInterface
{
    /**
     * Convert Markdown source into HTML.
     * @param string $markdown
     * @return string
     */
    public function parse($markdown);
}
