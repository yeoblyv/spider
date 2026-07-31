<?php
namespace Spider\Markdown;

class MarkdownHeaderBlockParser implements MarkdownBlockParserInterface
{
    private $inline;

    public function __construct(MarkdownInlineParser $inline)
    {
        $this->inline = $inline;
    }

    public function match($line)
    {
        return preg_match('/^\s*#{1,6}\s+/', $line);
    }

    public function parse(array $lines, $startLine)
    {
        $line = $lines[$startLine];
        if (preg_match('/^\s*(#{1,6})\s+(.*)$/', $line, $m)) {
            $level = strlen($m[1]);
            $content = $this->inline->parse(trim($m[2]));
            return ["<h$level>$content</h$level>", 1];
        }
        return ['', 1];
    }
}
