<?php

declare(strict_types=1);

namespace Spider\Markdown;

use Spider\Markdown\Block\Block;
use Spider\Markdown\Block\BlockType;
use Spider\Markdown\Inline\InlineParser;

/**
 * Walks a {@see Block} tree and renders it to HTML, calling
 * {@see InlineParser} once per leaf block's raw text.
 *
 * Also owns Spider's one non-CommonMark extension of its own: every heading
 * gets a stable, de-duplicated `id` — an auto-generated kebab-case slug of
 * its text, or an explicit `{#anchor}` suffix — so `docs/`'s cross-page
 * `#anchor` links resolve in the rendered site.
 */
final class HtmlRenderer
{
    private InlineParser $inline;

    /** @var array<string, int> */
    private array $usedAnchors = [];

    /** @param array<string, array{dest: string, title: ?string}> $references */
    public function __construct(array $references)
    {
        $this->inline = new InlineParser($references);
    }

    public function render(Block $document): string
    {
        $this->usedAnchors = [];

        return $this->renderChildren($document, false);
    }

    private function renderChildren(Block $parent, bool $tight): string
    {
        $html = '';
        foreach ($parent->children as $child) {
            $piece = $this->renderBlock($child, $tight);
            if ($piece === '') {
                continue;
            }
            if ($html !== '' && !str_ends_with($html, "\n")) {
                $html .= "\n";
            }
            $html .= $piece;
        }

        return $html;
    }

    private function renderBlock(Block $block, bool $tight): string
    {
        return match ($block->type) {
            BlockType::Heading => $this->renderHeading($block),
            BlockType::ThematicBreak => "<hr />\n",
            BlockType::Paragraph => $this->renderParagraph($block, $tight),
            BlockType::CodeBlock => $this->renderCodeBlock($block),
            BlockType::HtmlBlock => $this->renderHtmlBlock($block),
            BlockType::BlockQuote => "<blockquote>\n" . $this->renderChildren($block, false) . "</blockquote>\n",
            BlockType::ListBlock => $this->renderList($block),
            BlockType::ListItem => '', // rendered by renderList()
            BlockType::Table => $this->renderTable($block),
            BlockType::Document => $this->renderChildren($block, false),
        };
    }

    private function renderHeading(Block $block): string
    {
        $text = $block->lines[0] ?? '';
        $anchor = null;
        if (preg_match('/^(.*?)\s*\{#([a-z0-9-]+)\}\s*$/i', $text, $m) === 1) {
            $text = $m[1];
            $anchor = strtolower($m[2]);
        }
        $id = $this->uniqueAnchor($anchor ?? $this->slugify($text));
        $level = $block->headingLevel;

        return "<h{$level} id=\"{$id}\">" . $this->inline->parse($text) . "</h{$level}>\n";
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

    private function renderParagraph(Block $block, bool $tight): string
    {
        $content = $this->inline->parse(implode("\n", $block->lines));
        if ($tight) {
            return $content;
        }

        return "<p>{$content}</p>\n";
    }

    private function renderCodeBlock(Block $block): string
    {
        $lines = $block->lines;
        if (!$block->codeIsFenced) {
            while ($lines !== [] && trim((string)$lines[0]) === '') {
                array_shift($lines);
            }
            while ($lines !== [] && trim((string)end($lines)) === '') {
                array_pop($lines);
            }
        }

        $content = $lines === [] ? '' : implode("\n", $lines) . "\n";
        $class = '';
        if ($block->codeIsFenced && $block->codeInfo !== null) {
            $lang = trim(strtok($block->codeInfo, " \t") ?: '');
            if ($lang !== '') {
                $class = ' class="language-' . htmlspecialchars($lang, ENT_COMPAT | ENT_SUBSTITUTE, 'UTF-8') . '"';
            }
        }

        return "<pre><code{$class}>" . htmlspecialchars($content, ENT_COMPAT | ENT_SUBSTITUTE, 'UTF-8') . "</code></pre>\n";
    }

    /**
     * HTML blocks are recognized structurally per spec, but — like inline
     * raw HTML — rendered escaped rather than passed through verbatim; see
     * {@see InlineParser}'s docblock for the reasoning.
     */
    private function renderHtmlBlock(Block $block): string
    {
        $content = implode("\n", $block->lines);

        return '<p>' . htmlspecialchars($content, ENT_COMPAT | ENT_SUBSTITUTE, 'UTF-8') . "</p>\n";
    }

    private function renderList(Block $block): string
    {
        $tag = $block->listIsOrdered ? 'ol' : 'ul';
        $startAttr = ($block->listIsOrdered && $block->listStart !== 1) ? ' start="' . $block->listStart . '"' : '';

        $html = "<{$tag}{$startAttr}>\n";
        foreach ($block->children as $item) {
            $html .= '<li>' . $this->renderChildren($item, $block->listTight) . "</li>\n";
        }
        $html .= "</{$tag}>\n";

        return $html;
    }

    private function renderTable(Block $block): string
    {
        $html = "<table>\n<thead>\n<tr>\n";
        foreach ($block->tableHeader as $i => $cell) {
            $align = $block->tableAlign[$i] ?? '';
            $attr = $align !== '' ? " style=\"text-align:{$align}\"" : '';
            $html .= "<th{$attr}>" . $this->inline->parse($cell) . "</th>\n";
        }
        $html .= "</tr>\n</thead>\n";

        if ($block->tableRows !== []) {
            $html .= "<tbody>\n";
            foreach ($block->tableRows as $row) {
                $html .= "<tr>\n";
                foreach ($row as $i => $cell) {
                    $align = $block->tableAlign[$i] ?? '';
                    $attr = $align !== '' ? " style=\"text-align:{$align}\"" : '';
                    $html .= "<td{$attr}>" . $this->inline->parse($cell) . "</td>\n";
                }
                $html .= "</tr>\n";
            }
            $html .= "</tbody>\n";
        }
        $html .= "</table>\n";

        return $html;
    }
}
