<?php

declare(strict_types=1);

namespace Spider\Markdown;

/**
 * Renders inline Markdown to HTML.
 *
 * Input is HTML-escaped up front, so the output is XSS-safe by default; link
 * and image URLs are additionally passed through a scheme allow-list.
 */
final class MarkdownInlineParser
{
    /**
     * URL schemes permitted in links and images.
     * @var string[]
     */
    private array $allowedSchemes = ['http', 'https', 'mailto'];

    /**
     * Narrow allow-list of data: URIs, images only.
     * @var string[]
     */
    private array $allowedDataImage = ['data:image/png;', 'data:image/jpeg;', 'data:image/gif;', 'data:image/webp;'];

    private function esc(string $s): string
    {
        return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function sanitizeUrl(string $url, bool $forImage = false): ?string
    {
        $url = trim($url);

        if ($forImage) {
            $prefix = substr($url, 0, 20);
            foreach ($this->allowedDataImage as $p) {
                if (stripos($prefix, $p) === 0) {
                    return $url;
                }
            }
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);
        if ($scheme === null || $scheme === false) {
            // Relative paths and bare anchors are allowed.
            if (str_starts_with($url, '/') || str_starts_with($url, './') || str_starts_with($url, '../')) {
                return $url;
            }
            if (str_starts_with($url, '#')) {
                return $url;
            }
            // Reject scheme-less strings that smuggle in a dangerous scheme.
            if (stripos($url, 'javascript:') === 0) {
                return null;
            }
            if (stripos($url, 'data:') === 0) {
                return null;
            }
            return $url;
        }

        $scheme = strtolower($scheme);
        if (!in_array($scheme, $this->allowedSchemes, true)) {
            return null;
        }
        return $url;
    }

    public function parse(string $text): string
    {
        // Escape everything first so raw HTML can never pass through.
        $text = $this->esc($text);

        // Inline code spans are pulled out to a placeholder and restored
        // verbatim at the very end, protected from every transformation
        // below: without this, a bold/italic regex re-scanning the whole
        // string could match literal underscores/asterisks inside code
        // content (e.g. Python's `__init__`), corrupting it — and since
        // $m[1] here is already-escaped text (from the esc() call above),
        // escaping it again would double-escape every entity it contains.
        $codeSpans = [];
        $text = preg_replace_callback('/`([^`]+)`/u', function ($m) use (&$codeSpans) {
            $token = "\x00" . count($codeSpans) . "\x00";
            $codeSpans[$token] = '<code>' . $m[1] . '</code>';

            return $token;
        }, $text);

        // ***bold+italic***
        $text = preg_replace('/\*\*\*([^\*]+)\*\*\*/u', '<strong><em>$1</em></strong>', $text);

        // **bold** / __bold__
        $text = preg_replace('/\*\*([^\*]+)\*\*/u', '<strong>$1</strong>', $text);
        $text = preg_replace('/__([^_]+)__ /u', '<strong>$1</strong> ', $text);
        $text = preg_replace('/__([^_]+)__/u', '<strong>$1</strong>', $text);

        // *italic* / _italic_
        $text = preg_replace('/\*([^\*]+)\*/u', '<em>$1</em>', $text);
        $text = preg_replace('/_([^_]+)_/u', '<em>$1</em>', $text);

        // ~~strike~~
        $text = preg_replace('/~~([^~]+)~~/u', '<del>$1</del>', $text);

        // Images: ![alt](url "title")
        $text = preg_replace_callback('/!\[([^\]]*)\]\(([^)\s]+)(?:\s"([^"]*)")?\)/u', function ($m) {
            $alt   = $this->esc($m[1]);
            $url   = $this->sanitizeUrl(html_entity_decode($m[2], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), true);
            $title = isset($m[3]) ? $this->esc($m[3]) : null;
            if ($url === null) {
                return $alt;
            } // Unsafe URL: fall back to plain alt text.
            return '<img src="' . $this->esc($url) . '" alt="' . $alt . '"' . ($title ? ' title="' . $title . '"' : '') . '>';
        }, $text);

        // Links: [text](url "title")
        $text = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)(?:\s"([^"]*)")?\)/u', function ($m) {
            $label = $m[1]; // already escaped
            $url   = $this->sanitizeUrl(html_entity_decode($m[2], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), false);
            $title = isset($m[3]) ? $this->esc($m[3]) : null;
            if ($url === null) {
                return $label;
            } // Unsafe URL: leave the bare label.
            return '<a href="' . $this->esc($url) . '"' . ($title ? ' title="' . $title . '"' : '') . '>' . $label . '</a>';
        }, $text);

        return strtr($text, $codeSpans);
    }
}
