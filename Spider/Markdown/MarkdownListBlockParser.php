<?php
namespace Spider\Markdown;

class MarkdownListBlockParser implements MarkdownBlockParserInterface
{
    private $inline;

    public function __construct(MarkdownInlineParser $inline)
    {
        $this->inline = $inline;
    }

    public function match($line)
    {
        return preg_match('/^\s*([-+*]|\d+\.)\s+/', $line);
    }

    public function parse(array $lines, $startLine)
    {
        $isOrdered = preg_match('/^\s*\d+\./', $lines[$startLine]);
        $tag = $isOrdered ? 'ol' : 'ul';
        $items = [];
        $i = $startLine;
        while ($i < count($lines) && preg_match('/^\s*(' . ($isOrdered ? '\d+\.' : '[-+*]') . ')\s+/', $lines[$i])) {
            $line = preg_replace('/^\s*(' . ($isOrdered ? '\d+\.' : '[-+*]') . ')\s+/', '', $lines[$i]);
            $items[] = '<li>' . $this->inline->parse(trim($line)) . '</li>';
            $i++;
        }
        $html = "<$tag>\n" . implode("\n", $items) . "\n</$tag>";
        return [$html, $i - $startLine];
    }
}
