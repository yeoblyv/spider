<?php

declare(strict_types=1);

namespace Spider\Markdown;

class MarkdownHeaderBlockParser implements MarkdownBlockParserInterface
{
    private MarkdownInlineParser $inline;

    public function __construct(MarkdownInlineParser $inline)
    {
        $this->inline = $inline;
    }

    public function match(string $line): bool
    {
        return (bool)preg_match('/^\s*#{1,6}\s+/', $line);
    }

    /**
     * @param string[] $lines
     * @return array{0: string|null, 1: int}
     */
    public function parse(array $lines, int $startLine): array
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
