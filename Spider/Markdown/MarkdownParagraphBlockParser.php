<?php

declare(strict_types=1);

namespace Spider\Markdown;

class MarkdownParagraphBlockParser implements MarkdownBlockParserInterface
{
    private MarkdownInlineParser $inline;
    public function __construct(MarkdownInlineParser $inline)
    {
        $this->inline = $inline;
    }

    public function match(string $line): bool
    {
        return trim($line) !== '';
    }

    /**
     * @param string[] $lines
     * @return array{0: string|null, 1: int}
     */
    public function parse(array $lines, int $startLine): array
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
