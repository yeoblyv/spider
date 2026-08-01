<?php

declare(strict_types=1);

namespace Spider\Markdown;

class MarkdownHeaderBlockParser implements MarkdownBlockParserInterface
{
    private MarkdownInlineParser $inline;

    /** @var array<string, int> Anchor => how many times it's been assigned so far, for de-duplication. */
    private array $usedAnchors = [];

    public function __construct(MarkdownInlineParser $inline)
    {
        $this->inline = $inline;
    }

    public function match(string $line): bool
    {
        return (bool)preg_match('/^\s*#{1,6}\s+/', $line);
    }

    /** Clears anchor de-duplication state — called by {@see MarkdownParser::parse()} at the start of every document, since this parser instance is reused across documents. */
    public function reset(): void
    {
        $this->usedAnchors = [];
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
            $text = trim($m[2]);

            // A trailing "{#custom-anchor}" overrides the auto-generated
            // slug — needed for a heading whose plain text would make a
            // poor anchor (e.g. a method signature full of punctuation).
            $anchor = null;
            if (preg_match('/^(.*?)\s*\{#([a-z0-9-]+)\}\s*$/i', $text, $am) === 1) {
                $text = trim($am[1]);
                $anchor = strtolower($am[2]);
            }

            $id = $this->uniqueAnchor($anchor ?? $this->slugify($text));
            $content = $this->inline->parse($text);

            return ["<h{$level} id=\"{$id}\">{$content}</h{$level}>", 1];
        }
        return ['', 1];
    }

    private function slugify(string $text): string
    {
        $text = strtolower($text);
        $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? $text;

        return trim($text, '-');
    }

    private function uniqueAnchor(string $anchor): string
    {
        if ($anchor === '') {
            $anchor = 'section';
        }
        if (!isset($this->usedAnchors[$anchor])) {
            $this->usedAnchors[$anchor] = 0;

            return $anchor;
        }

        $this->usedAnchors[$anchor]++;

        return "{$anchor}-{$this->usedAnchors[$anchor]}";
    }
}
