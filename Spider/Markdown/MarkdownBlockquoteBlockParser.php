<?php

declare(strict_types=1);

namespace Spider\Markdown;

class MarkdownBlockquoteBlockParser implements MarkdownBlockParserInterface
{
    private MarkdownInlineParser $inline;

    public function __construct(MarkdownInlineParser $inline)
    {
        $this->inline = $inline;
    }

    public function match(string $line): bool
    {
        return (bool)preg_match('/^\s*>/', $line);
    }

    /**
     * @param string[] $lines
     * @return array{0: string|null, 1: int}
     */
    public function parse(array $lines, int $startLine): array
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
