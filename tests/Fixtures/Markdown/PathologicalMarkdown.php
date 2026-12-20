<?php

declare(strict_types=1);

namespace Tests\Fixtures\Markdown;

/**
 * Inputs that drive a naive Markdown parser into super-linear time or
 * memory, each built to a requested size. Several mirror the pathological
 * cases cmark and commonmark.js test against.
 */
final class PathologicalMarkdown
{
    /** @return list<string> */
    public static function names(): array
    {
        return [
            'nested lists on one line',
            'nested block quotes on one line',
            'indented list ladder',
            'nested brackets',
            'link openers without closers',
            'link closers without openers',
            'openers then links',
            'bracket and parenthesis pattern',
            'unclosed angle link destinations',
            'unclosed link destinations',
            'unclosed link titles',
            'link openers and emphasis closers',
            'many reference definitions',
            'run of less-than signs',
            'less-than signs and one greater-than sign',
            'unclosed tags and one greater-than sign',
            'unclosed comments',
            'backtick runs of growing length',
            'alternating emphasis delimiters',
            'emphasis pairs',
            'nested strong and emphasis',
            'delimiter runs that are multiples of three',
            'long link label',
            'one huge table row',
        ];
    }

    /** Builds case $name at about $bytes bytes, never more; $multiline wraps it every 61 bytes. */
    public static function build(string $name, int $bytes, bool $multiline = false): string
    {
        $half = intdiv($bytes, 2);
        $text = match ($name) {
            'nested lists on one line' => self::fill('- ', $bytes, '', 'a'),
            'nested block quotes on one line' => self::fill('> ', $bytes, '', 'a'),
            'indented list ladder' => self::ladder($bytes),
            'nested brackets' => str_repeat('[', $half - 1) . 'a' . str_repeat(']', $half - 1),
            'link openers without closers' => self::fill('[a', $bytes),
            'link closers without openers' => self::fill('a]', $bytes),
            'openers then links' => str_repeat('[', $half) . self::fill('[a](b)', $half),
            'bracket and parenthesis pattern' => self::fill('[ (](', $bytes),
            'unclosed angle link destinations' => self::fill('[a](<b', $bytes),
            'unclosed link destinations' => self::fill('[a](b', $bytes),
            'unclosed link titles' => self::fill('[a](b (', $bytes),
            'link openers and emphasis closers' => self::fill('[ a_', $bytes),
            'many reference definitions' => self::references($bytes),
            'run of less-than signs' => self::fill('<', $bytes),
            'less-than signs and one greater-than sign' => self::fill('<', $bytes, '', '>'),
            'unclosed tags and one greater-than sign' => self::fill('<a ', $bytes, '', '>'),
            'unclosed comments' => self::fill('<!--', $bytes, '</'),
            'backtick runs of growing length' => self::backticks($bytes),
            'alternating emphasis delimiters' => self::fill('*_', $bytes),
            'emphasis pairs' => self::fill('*a* ', $bytes),
            'nested strong and emphasis' => self::fill('*a **a ', $bytes),
            'delimiter runs that are multiples of three' => self::fill('c* ', $bytes, 'a**b'),
            'long link label' => '[' . str_repeat('a', $bytes - 2) . ']',
            'one huge table row' => self::table($bytes),
            default => throw new \InvalidArgumentException("Unknown case: {$name}"),
        };

        if ($multiline) {
            $text = implode("\n", str_split($text, 61));
        }

        return substr($text, 0, $bytes);
    }

    private static function fill(string $unit, int $bytes, string $prefix = '', string $suffix = ''): string
    {
        $count = max(1, intdiv($bytes - strlen($prefix) - strlen($suffix), strlen($unit)));

        return $prefix . str_repeat($unit, $count) . $suffix;
    }

    private static function ladder(int $bytes): string
    {
        $text = '';
        for ($depth = 0; strlen($text) < $bytes; $depth++) {
            $text .= str_repeat('  ', $depth) . "* a\n";
        }

        return $text;
    }

    private static function references(int $bytes): string
    {
        $definitions = '';
        $uses = '';
        for ($i = 0; strlen($definitions) + strlen($uses) < $bytes; $i++) {
            $definitions .= "[{$i}]: u\n";
            $uses .= "[{$i}] ";
        }

        return $definitions . "\n" . $uses;
    }

    private static function backticks(int $bytes): string
    {
        $text = '';
        for ($length = 1; strlen($text) < $bytes; $length++) {
            $text .= 'e' . str_repeat('`', $length);
        }

        return $text;
    }

    private static function table(int $bytes): string
    {
        $columns = intdiv($bytes, 8);

        return str_repeat('|a', $columns) . "|\n" . str_repeat('|-', $columns) . "|\n" . str_repeat('|b', $columns) . "|\n";
    }
}
