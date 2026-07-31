<?php

declare(strict_types=1);

namespace Spider\Markdown;

class MarkdownHrBlockParser implements MarkdownBlockParserInterface
{
    public function match(string $line): bool
    {
        return (bool)preg_match('/^\s*([-*])(\s*\1){2,}\s*$/', $line);
    }

    /**
     * @param string[] $lines
     * @return array{0: string|null, 1: int}
     */
    public function parse(array $lines, int $startLine): array
    {
        return ['<hr>', 1];
    }
}
