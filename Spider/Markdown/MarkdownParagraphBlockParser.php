<?php
namespace Spider\Markdown;

class MarkdownParagraphBlockParser implements MarkdownBlockParserInterface
{
    private $inline;
    public function __construct(MarkdownInlineParser $inline)
    {
        $this->inline = $inline;
    }

    public function match($line)
    {
        return trim($line) !== '';
    }

    public function parse(array $lines, $startLine)
    {
        $block = [];
        $i = $startLine;
        while ($i < count($lines) && trim($lines[$i]) !== '') {
            $block[] = $lines[$i];
            $i++;
        }
        $html = '<p>' . $this->inline->parse(trim(implode(' ', $block))) . '</p>';
        return [$html, $i - $startLine];
    }
}
