<?php

declare(strict_types=1);

namespace Spider\Markdown;

/**
 * UTF-8 handling shared by the Markdown parsers.
 *
 * @internal
 */
final class Utf8
{
    /**
     * Returns $text with every invalid UTF-8 sequence replaced by U+FFFD,
     * as cmark does, and records with PHP that the result is valid UTF-8.
     *
     * The second part matters for speed: a /u regex matched at an offset
     * other than 0 re-validates the whole subject on every call unless PHP
     * already knows the string is valid, which one successful match from
     * offset 0 records. Without it, scanning a long text with anchored /u
     * matches is quadratic.
     */
    public static function prepare(string $text): string
    {
        if (preg_match('//u', $text) === 1) {
            return $text;
        }

        $previous = mb_substitute_character();
        mb_substitute_character(0xFFFD);
        try {
            $text = mb_scrub($text, 'UTF-8');
        } finally {
            mb_substitute_character($previous);
        }
        preg_match('//u', $text);

        return $text;
    }
}
