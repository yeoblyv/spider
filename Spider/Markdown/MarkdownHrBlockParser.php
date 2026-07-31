<?php
namespace Spider\Markdown;

class MarkdownHrBlockParser implements MarkdownBlockParserInterface
{
    public function match($line)
    {
        return preg_match('/^\s*([-*])(\s*\1){2,}\s*$/', $line);
    }

    public function parse(array $lines, $startLine)
    {
        return ['<hr>', 1];
    }
}
