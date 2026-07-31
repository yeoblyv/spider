<?php

declare(strict_types=1);

namespace Spider\Markdown;

class MarkdownTableBlockParser implements MarkdownBlockParserInterface
{
    private MarkdownInlineParser $inline;
    public function __construct(MarkdownInlineParser $inline)
    {
        $this->inline = $inline;
    }

    public function match(string $line): bool
    {
        return strpos($line, '|') !== false;
    }

    /**
     * @param string[] $lines
     * @return array{0: string|null, 1: int}
     */
    public function parse(array $lines, int $startLine): array
    {
        // A real table requires a delimiter row (---|---) beneath the header.
        $header = trim($lines[$startLine]);
        $next = isset($lines[$startLine + 1]) ? $lines[$startLine + 1] : '';
        if (!preg_match('/^\s*\|?\s*[:-]+/', $next)) {
            return [null, 0];
        }

        $thead = explode('|', trim($header, '| '));
        $thead = array_map('trim', $thead);
        $tbody = [];
        $i = $startLine + 2;
        while ($i < count($lines) && strpos($lines[$i], '|') !== false) {
            $row = array_map('trim', explode('|', trim($lines[$i], '| ')));
            $tbody[] = $row;
            $i++;
        }

        $html = '<table><thead><tr>';
        foreach ($thead as $cell) {
            $html .= '<th>' . $this->inline->parse($cell) . '</th>';
        }
        $html .= '</tr></thead><tbody>';
        foreach ($tbody as $row) {
            $html .= '<tr>';
            foreach ($row as $cell) {
                $html .= '<td>' . $this->inline->parse($cell) . '</td>';
            }
            $html .= '</tr>';
        }
        $html .= '</tbody></table>';

        return [$html, $i - $startLine];
    }
}
