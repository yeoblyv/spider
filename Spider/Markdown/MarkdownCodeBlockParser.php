<?php
namespace Spider\Markdown;

class MarkdownCodeBlockParser implements MarkdownBlockParserInterface
{
    public function match($line)
    {
        return preg_match('/^\s*```/', $line);
    }

    public function parse(array $lines, $startLine)
    {
        $lang = '';
        if (preg_match('/^\s*```(\w+)?/', $lines[$startLine], $m)) {
            $lang = isset($m[1]) ? $m[1] : '';
        }
        $code = [];
        $i = $startLine + 1;
        while ($i < count($lines) && !preg_match('/^\s*```/', $lines[$i])) {
            $code[] = $lines[$i];
            $i++;
        }
        $html = '<pre><code' . ($lang ? ' class="language-' . htmlspecialchars($lang) . '"' : '') . '>' .
            htmlspecialchars(implode("\n", $code)) . '</code></pre>';
        $consumed = $i - $startLine + 1;
        return [$html, $consumed];
    }
}
