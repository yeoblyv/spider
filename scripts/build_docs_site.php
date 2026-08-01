<?php

declare(strict_types=1);

/**
 * Renders every page under docs/ to static HTML using Spider's own
 * Markdown engine (Spider\Markdown\MarkdownParser) — no external
 * site generator, no Node.js toolchain: the framework serves its own
 * documentation with the same parser an application would use to render
 * user content.
 *
 * Output goes to build/docs-site/ (gitignored, a build artifact — see
 * AGENTS_UNIVERSAL §6.2/§6.3: build output is never committed), mirroring
 * docs/'s own directory structure with .md swapped for .html. Internal
 * `.md`/`.md#anchor` links are rewritten to `.html`/`.html#anchor` so the
 * rendered site is self-contained and clickable.
 */

require_once __DIR__ . '/../vendor/autoload.php';

use Spider\Markdown\MarkdownParser;

const DOCS_DIR = __DIR__ . '/../docs';
const SITE_DIR = __DIR__ . '/../build/docs-site';

/** @return array{0: array<string, string>, 1: string} [front matter, body] */
function splitFrontMatter(string $source): array
{
    if (preg_match('/^---\n(.*?)\n---\n(.*)$/s', $source, $m) !== 1) {
        return [[], $source];
    }

    $meta = [];
    foreach (explode("\n", $m[1]) as $line) {
        if (preg_match('/^([a-z]+):\s*(.*)$/', trim($line), $kv) === 1) {
            $meta[$kv[1]] = trim($kv[2]);
        }
    }

    return [$meta, $m[2]];
}

/** Rewrites relative "*.md"/"*.md#anchor" links to "*.html"/"*.html#anchor" so the static site's internal links resolve. */
function rewriteMarkdownLinks(string $markdown): string
{
    return preg_replace('/(\]\([^)\s]*?)\.md(#[^)\s]*)?\)/', '$1.html$2)', $markdown) ?? $markdown;
}

/**
 * Parses docs/reference-index.md's registry table into the sidebar's data
 * source, so the site nav stays in sync with the same table contributors
 * already maintain when adding a page.
 *
 * @return list<array{id: string, title: string, path: string, category: string}>
 */
function loadRegistry(): array
{
    $content = file_get_contents(DOCS_DIR . '/reference-index.md');
    if ($content === false) {
        return [];
    }

    $entries = [];
    foreach (explode("\n", $content) as $line) {
        if (preg_match('/^\|\s*`([^`]+)`\s*\|\s*(.+?)\s*\|\s*`([^`]+)`\s*\|\s*(.+?)\s*\|\s*(.+?)\s*\|$/', $line, $m) === 1) {
            $entries[] = ['id' => $m[1], 'title' => $m[2], 'path' => $m[3], 'category' => $m[4]];
        }
    }

    return $entries;
}

/** @param list<array{id: string, title: string, path: string, category: string}> $registry */
function renderSidebar(array $registry, string $currentRelativePath): string
{
    $categoryOrder = ['Home', 'Getting Started', 'Architecture', 'Extending', 'API Reference', 'Contributing', 'Specification', 'Planning'];

    $byCategory = [];
    foreach ($registry as $entry) {
        $byCategory[$entry['category']][] = $entry;
    }

    $categories = array_unique([...$categoryOrder, ...array_keys($byCategory)]);

    $html = '<nav class="sidebar">';
    foreach ($categories as $category) {
        if (!isset($byCategory[$category])) {
            continue;
        }
        $html .= '<h3>' . htmlspecialchars($category) . '</h3><ul>';
        foreach ($byCategory[$category] as $entry) {
            $href = htmlspecialchars(str_replace('docs/', '', $entry['path']));
            $href = preg_replace('/\.md$/', '.html', $href) ?? $href;
            $isCurrent = $href === $currentRelativePath;
            $html .= '<li><a href="/' . $href . '"' . ($isCurrent ? ' class="current" aria-current="page"' : '') . '>'
                . htmlspecialchars($entry['title']) . '</a></li>';
        }
        $html .= '</ul>';
    }
    $html .= '</nav>';

    return $html;
}

function pageTemplate(string $title, string $sidebar, string $body): string
{
    return <<<HTML
    <!doctype html>
    <html lang="en">
    <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{$title} · Spider</title>
    <style>
    :root { color-scheme: light dark; --fg: #1a1a1a; --bg: #fff; --muted: #666; --border: #e2e2e2; --accent: #5b4fe0; --code-bg: #f5f5f7; }
    @media (prefers-color-scheme: dark) { :root { --fg: #eee; --bg: #14141a; --muted: #9a9aa5; --border: #2c2c36; --code-bg: #1d1d26; } }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: -apple-system, "Segoe UI", Roboto, sans-serif; color: var(--fg); background: var(--bg); line-height: 1.6; }
    .layout { display: flex; max-width: 1200px; margin: 0 auto; }
    .sidebar { flex: 0 0 240px; padding: 2rem 1rem; border-right: 1px solid var(--border); position: sticky; top: 0; height: 100vh; overflow-y: auto; }
    .sidebar h3 { font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--muted); margin: 1.25rem 0 0.4rem; }
    .sidebar ul { list-style: none; margin: 0; padding: 0; }
    .sidebar a { display: block; padding: 0.2rem 0; color: var(--fg); text-decoration: none; font-size: 0.9rem; }
    .sidebar a:hover { color: var(--accent); }
    .sidebar a.current { color: var(--accent); font-weight: 600; }
    main { flex: 1; min-width: 0; padding: 2rem 2.5rem 4rem; }
    main :first-child { margin-top: 0; }
    h1, h2, h3 { line-height: 1.25; }
    h2 { border-bottom: 1px solid var(--border); padding-bottom: 0.3rem; margin-top: 2.5rem; }
    a { color: var(--accent); }
    code { background: var(--code-bg); padding: 0.15em 0.4em; border-radius: 4px; font-size: 0.9em; }
    pre { background: var(--code-bg); padding: 1rem; border-radius: 8px; overflow-x: auto; }
    pre code { background: none; padding: 0; }
    table { border-collapse: collapse; width: 100%; margin: 1rem 0; }
    th, td { border: 1px solid var(--border); padding: 0.5rem 0.75rem; text-align: left; }
    blockquote { border-left: 3px solid var(--accent); margin: 1rem 0; padding: 0.25rem 1rem; color: var(--muted); }
    img { max-width: 100%; }
    </style>
    </head>
    <body>
    <div class="layout">
    {$sidebar}
    <main>
    {$body}
    </main>
    </div>
    </body>
    </html>
    HTML;
}

function main(): void
{
    $parser = new MarkdownParser();
    $registry = loadRegistry();

    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(DOCS_DIR));
    $mdFiles = new RegexIterator($iterator, '/\.md$/i');

    $pageCount = 0;
    foreach ($mdFiles as $file) {
        $sourcePath = (string)$file->getRealPath();
        $relativePath = str_replace('\\', '/', substr($sourcePath, strlen(realpath(DOCS_DIR)) + 1));

        $source = file_get_contents($sourcePath);
        if ($source === false) {
            continue;
        }

        [$meta, $body] = splitFrontMatter($source);
        $html = $parser->parse(rewriteMarkdownLinks($body));

        $outputRelativePath = preg_replace('/\.md$/i', '.html', $relativePath) ?? $relativePath;
        $outputPath = SITE_DIR . '/' . $outputRelativePath;

        $outputDir = dirname($outputPath);
        if (!is_dir($outputDir)) {
            mkdir($outputDir, 0777, true);
        }

        $title = $meta['title'] ?? pathinfo($relativePath, PATHINFO_FILENAME);
        $sidebar = renderSidebar($registry, $outputRelativePath);

        file_put_contents($outputPath, pageTemplate($title, $sidebar, $html));
        $pageCount++;
    }

    // docs/README.md is the site's own index — mirror it to /index.html too, so "/" resolves.
    $readmeOutput = SITE_DIR . '/README.html';
    if (is_file($readmeOutput)) {
        copy($readmeOutput, SITE_DIR . '/index.html');
    }

    echo "Built {$pageCount} pages to " . realpath(SITE_DIR) . "\n";
}

main();
