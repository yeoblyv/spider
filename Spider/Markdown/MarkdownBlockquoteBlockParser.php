<?php
namespace Spider\Markdown;

class MarkdownBlockquoteBlockParser implements MarkdownBlockParserInterface
{
    private $inline;

    public function __construct(MarkdownInlineParser $inline)
    {
        $this->inline = $inline;
    }

    public function match($line)
    {
        return preg_match('/^\s*>/', $line);
    }

    public function parse(array $lines, $startLine)
    {
        $block = [];
        $i = $startLine;
        while ($i < count($lines) && preg_match('/^\s*>/', $lines[$i])) {
            $block[] = preg_replace('/^\s*> ?/', '', $lines[$i]);
            $i++;
        }
        $html = '<blockquote>' . $this->inline->parse(trim(implode("\n", $block))) . '</blockquote>';
        return [$html, $i - $startLine];
    }
}
