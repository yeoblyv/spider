<?php

declare(strict_types=1);

namespace Spider\Markdown;

class MarkdownListBlockParser implements MarkdownBlockParserInterface
{
    private MarkdownInlineParser $inline;

    public function __construct(MarkdownInlineParser $inline)
    {
        $this->inline = $inline;
    }

    public function match(string $line): bool
    {
        return (bool)preg_match('/^\s*([-+*]|\d+\.)\s+/', $line);
    }

    /**
     * @param string[] $lines
     * @return array{0: string|null, 1: int}
     */
    public function parse(array $lines, int $startLine): array
    {
        $isOrdered = (bool)preg_match('/^\s*\d+\./', $lines[$startLine]);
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
