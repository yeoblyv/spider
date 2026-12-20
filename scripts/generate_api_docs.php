<?php

declare(strict_types=1);

/**
 * Regenerates docs/api/ from every class/interface/enum/trait under Spider/,
 * one page per symbol, one entry per public method it declares itself
 * (inherited members — e.g. \RuntimeException's built-ins on an exception
 * subclass — are not this codebase's own public API and are skipped).
 *
 * Parsing a PHPDoc block correctly is the entire difficulty here: a
 * `@param`/`@return`/`@throws` type can itself contain spaces (generics like
 * `array<class-string, list<array{name: string, ...}>>`), so splitting on
 * the first whitespace character breaks on any non-trivial type. This
 * script tracks bracket depth instead, splitting on the first whitespace
 * seen at depth zero — see splitTypeAndRest().
 *
 * A symbol whose class doc-comment carries an @experimental tag gets
 * `status: experimental` in its front matter, a notice under its title and
 * a marker in the index.
 */

require_once __DIR__ . '/../vendor/autoload.php';

const SRC_DIR = __DIR__ . '/../Spider';
const DOCS_DIR = __DIR__ . '/../docs/api';

/**
 * Splits "TYPE rest..." into [type, rest], where TYPE may itself contain
 * spaces inside balanced <>/{}/()/[] (as PHPDoc generics/array-shapes do).
 * The split point is the first space encountered while bracket depth is 0.
 *
 * @return array{0: string, 1: string}
 */
function splitTypeAndRest(string $s): array
{
    $depth = 0;
    $length = strlen($s);

    for ($i = 0; $i < $length; $i++) {
        $ch = $s[$i];
        if ($ch === '<' || $ch === '{' || $ch === '(' || $ch === '[') {
            $depth++;
        } elseif ($ch === '>' || $ch === '}' || $ch === ')' || $ch === ']') {
            $depth--;
        } elseif ($ch === ' ' && $depth <= 0) {
            return [substr($s, 0, $i), trim(substr($s, $i + 1))];
        }
    }

    return [$s, ''];
}

/**
 * Parses a raw `/** ... *\/` doc-comment into its summary/description lines
 * and its tags, tolerant of multi-line tag content (a continuation line —
 * anything not starting with "@" — extends the most recently seen tag,
 * not the general description).
 *
 * @return array{description: list<string>, tags: array<string, list<string>>}
 */
function parseDocBlock(string|false $raw): array
{
    if ($raw === false) {
        return ['description' => [], 'tags' => []];
    }

    $lines = explode("\n", $raw);
    $description = [];
    $tags = [];
    $currentTag = null;

    foreach ($lines as $line) {
        $line = trim($line);
        $line = preg_replace('#^/\*\*#', '', $line) ?? $line;
        $line = preg_replace('#\*/$#', '', $line) ?? $line;
        $line = preg_replace('#^\*\s?#', '', $line) ?? $line;
        $line = trim($line);

        if ($line === '') {
            continue;
        }

        if (str_starts_with($line, '@')) {
            if (preg_match('/^@(\S+)\s*(.*)$/', $line, $m) === 1) {
                $currentTag = $m[1];
                $tags[$currentTag][] = $m[2];
            }
            continue;
        }

        if ($currentTag !== null && isset($tags[$currentTag])) {
            $lastIndex = array_key_last($tags[$currentTag]);
            $tags[$currentTag][$lastIndex] = trim($tags[$currentTag][$lastIndex] . ' ' . $line);
            continue;
        }

        $description[] = $line;
    }

    return ['description' => $description, 'tags' => $tags];
}

/** @return list<class-string> Every user-defined class/interface/enum/trait under Spider/, alphabetically by FQCN. */
function discoverSymbols(): array
{
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(SRC_DIR));
    $phpFiles = new RegexIterator($iterator, '/^.+\.php$/i', RecursiveRegexIterator::GET_MATCH);

    $symbols = [];
    foreach ($phpFiles as $file) {
        $relativePath = substr($file[0], strlen(SRC_DIR) + 1);
        // Normalizes whichever separator the OS handed back (RecursiveDirectoryIterator
        // yields native-separator paths — "\" on Windows, "/" elsewhere) to "\" for the FQCN.
        $className = 'Spider\\' . str_replace('.php', '', strtr($relativePath, ['/' => '\\']));

        if (class_exists($className) || interface_exists($className) || trait_exists($className)) {
            $symbols[] = $className;
        }
    }

    sort($symbols);

    return $symbols;
}

/**
 * @param list<class-string> $symbols
 * @return array<string, class-string> Short name (lowercase) => FQCN, after resolving collisions by warning and keeping the first one seen.
 */
function assignFileNames(array $symbols): array
{
    $byShortName = [];
    foreach ($symbols as $className) {
        $shortName = strtolower((new ReflectionClass($className))->getShortName());
        if (isset($byShortName[$shortName])) {
            fwrite(STDERR, "Warning: \"{$shortName}.md\" already used by {$byShortName[$shortName]} — skipping {$className}.\n");
            continue;
        }
        $byShortName[$shortName] = $className;
    }

    return $byShortName;
}

/** @param class-string $className */
function isExperimental(string $className): bool
{
    return isset(parseDocBlock((new ReflectionClass($className))->getDocComment())['tags']['experimental']);
}

function renderMethod(ReflectionMethod $method, string $anchorPrefix): string
{
    $params = [];
    foreach ($method->getParameters() as $param) {
        $type = $param->getType() !== null ? (string)$param->getType() : 'mixed';
        $params[] = "{$type} \${$param->getName()}";
    }
    $returnType = $method->getReturnType() !== null ? (string)$method->getReturnType() : 'mixed';
    $signature = "{$method->getName()}(" . implode(', ', $params) . "): {$returnType}";
    $anchor = strtolower($anchorPrefix . '-' . $method->getName());

    $doc = parseDocBlock($method->getDocComment());

    $markdown = "### `{$signature}` {#{$anchor}}\n\n";
    if ($doc['description'] !== []) {
        $markdown .= implode(' ', $doc['description']) . "\n\n";
    }

    $paramDocs = [];
    foreach ($doc['tags']['param'] ?? [] as $entry) {
        [$type, $rest] = splitTypeAndRest($entry);
        if (preg_match('/^\$(\S+)\s*(.*)$/', $rest, $m) === 1) {
            $paramDocs[$m[1]] = ['type' => $type, 'desc' => $m[2]];
        }
    }

    if ($method->getNumberOfParameters() > 0) {
        $markdown .= "| Parameter | Type | Description |\n|---|---|---|\n";
        foreach ($method->getParameters() as $param) {
            $name = $param->getName();
            $type = $param->getType() !== null ? (string)$param->getType() : ($paramDocs[$name]['type'] ?? 'mixed');
            $desc = $paramDocs[$name]['desc'] ?? '';
            $markdown .= "| `\${$name}` | `{$type}` | {$desc} |\n";
        }
        $markdown .= "\n";
    }

    $returns = "`{$returnType}`";
    if (($doc['tags']['return'] ?? []) !== []) {
        [$returnDocType, $returnDesc] = splitTypeAndRest($doc['tags']['return'][0]);
        $returns = $returnDesc === '' ? "`{$returnDocType}`" : "`{$returnDocType}` — {$returnDesc}";
    }
    $markdown .= "**Returns** {$returns}\n";

    foreach ($doc['tags']['throws'] ?? [] as $entry) {
        [$throwsType, $throwsDesc] = splitTypeAndRest($entry);
        $markdown .= $throwsDesc === '' ? "**Throws** `{$throwsType}`\n" : "**Throws** `{$throwsType}` — {$throwsDesc}\n";
    }

    $since = $doc['tags']['since'][0] ?? '1.0.0';
    $markdown .= "**Since** {$since}";
    if (($doc['tags']['see'] ?? []) !== []) {
        $markdown .= ' · **See** ' . implode(', ', array_map(static fn (string $s): string => "`{$s}`", $doc['tags']['see']));
    }
    $markdown .= "\n\n";

    return $markdown;
}

function renderSymbol(string $className): string
{
    $reflection = new ReflectionClass($className);
    $shortName = $reflection->getShortName();
    $doc = parseDocBlock($reflection->getDocComment());

    $kind = match (true) {
        $reflection->isInterface() => 'Interface',
        $reflection->isEnum() => 'Enum',
        $reflection->isTrait() => 'Trait',
        $reflection->isAbstract() => 'Abstract class',
        default => 'Class',
    };

    $experimental = isset($doc['tags']['experimental']);

    $markdown = "---\n";
    $markdown .= 'id: api.' . strtolower($shortName) . "\n";
    $markdown .= "title: {$shortName}\n";
    $markdown .= 'slug: /api/' . strtolower($shortName) . "\n";
    $markdown .= "category: API Reference\n";
    $markdown .= "since: 1.0.0\n";
    $markdown .= 'status: ' . ($experimental ? 'experimental' : 'draft') . "\n";
    $markdown .= "---\n\n";
    $markdown .= "[Docs](../README.md) / [API Reference](./README.md) / **{$shortName}**\n\n";
    $markdown .= "# {$shortName}\n\n";
    if ($experimental) {
        $markdown .= "**Experimental.** Outside the SemVer promise. See [Stability](../architecture/stability.md).\n\n";
    }
    $markdown .= "*{$kind}* · `{$className}`\n\n";

    if ($doc['description'] !== []) {
        $markdown .= implode("\n", $doc['description']) . "\n\n";
    }

    $methods = array_values(array_filter(
        $reflection->getMethods(ReflectionMethod::IS_PUBLIC),
        static fn (ReflectionMethod $m): bool => $m->getDeclaringClass()->getName() === $className
    ));

    if ($methods !== []) {
        $markdown .= "## Methods\n\n";
        foreach ($methods as $method) {
            $markdown .= renderMethod($method, $shortName);
        }
    }

    return $markdown;
}

/** @param array<string, class-string> $byShortName */
function renderIndex(array $byShortName): string
{
    $byNamespace = [];
    foreach ($byShortName as $shortName => $className) {
        $namespace = substr($className, 0, strrpos($className, '\\') ?: 0);
        $byNamespace[$namespace][] = $shortName;
    }
    ksort($byNamespace);

    $markdown = "---\n";
    $markdown .= "id: api.index\n";
    $markdown .= "title: API Reference\n";
    $markdown .= "slug: /api\n";
    $markdown .= "category: API Reference\n";
    $markdown .= "since: 1.0.0\n";
    $markdown .= "status: draft\n";
    $markdown .= "---\n\n";
    $markdown .= "[Docs](../README.md) / **API Reference**\n\n";
    $markdown .= "# API Reference\n\n";
    $markdown .= "![status](https://img.shields.io/badge/status-draft-9e9e9e)\n";
    $markdown .= "![since](https://img.shields.io/badge/since-1.0.0-5b4fe0)\n";
    $markdown .= "![php](https://img.shields.io/badge/php-%3E%3D8.3-777bb4)\n\n";
    $markdown .= "Generated from doc-comments by `scripts/generate_api_docs.php` — every public class, interface, enum, and trait under `Spider/`, one page per symbol.\n\n";
    $markdown .= '**' . count($byShortName) . " symbols documented.**\n\n";
    $markdown .= "Symbols marked *(experimental)* are outside the SemVer promise; see [Stability](../architecture/stability.md).\n\n";

    foreach ($byNamespace as $namespace => $shortNames) {
        sort($shortNames);
        $markdown .= "## {$namespace}\n\n";
        foreach ($shortNames as $shortName) {
            $className = $byShortName[$shortName];
            $marker = isExperimental($className) ? ' *(experimental)*' : '';
            $markdown .= "- [{$className}](./" . strtolower($shortName) . ".md){$marker}\n";
        }
        $markdown .= "\n";
    }

    $markdown .= "## Changelog\n\n- `1.0.0` — Initial version.\n\n[Changelog]: ../../CHANGELOG.md\n";

    return $markdown;
}

if (!is_dir(DOCS_DIR)) {
    mkdir(DOCS_DIR, 0777, true);
}
foreach (glob(DOCS_DIR . '/*.md') ?: [] as $existing) {
    unlink($existing);
}

$symbols = discoverSymbols();
$byShortName = assignFileNames($symbols);

foreach ($byShortName as $shortName => $className) {
    file_put_contents(DOCS_DIR . '/' . $shortName . '.md', renderSymbol($className));
}

file_put_contents(DOCS_DIR . '/README.md', renderIndex($byShortName));

echo 'Generated ' . count($byShortName) . " API doc pages.\n";
