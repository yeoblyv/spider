<?php

declare(strict_types=1);

namespace Spider\Markdown\Inline;

/**
 * Decodes HTML5 named entities (`&amp;`) and numeric character references
 * (`&#65;`, `&#x41;`) per CommonMark §2.5 — both require a terminating `;`;
 * anything that doesn't resolve to a real entity/valid codepoint is left as
 * literal text (numeric references still fall back to U+FFFD, per spec).
 */
final class Entities
{
    public static function decode(string $text): string
    {
        return preg_replace_callback(
            '/&(#[Xx][0-9A-Fa-f]{1,6}|#[0-9]{1,7}|[A-Za-z][A-Za-z0-9]{1,31});/',
            static function (array $m): string {
                $body = $m[1];

                if ($body[0] === '#') {
                    $isHex = $body[1] === 'x' || $body[1] === 'X';
                    $digits = substr($body, $isHex ? 2 : 1);
                    $codepoint = (int)($isHex ? hexdec($digits) : $digits);

                    return self::codepointToUtf8(self::sanitizeCodepoint($codepoint));
                }

                $decoded = html_entity_decode($m[0], ENT_QUOTES | ENT_HTML5, 'UTF-8');

                return $decoded !== $m[0] ? $decoded : $m[0];
            },
            $text
        ) ?? $text;
    }

    private static function sanitizeCodepoint(int $codepoint): int
    {
        if ($codepoint === 0 || $codepoint > 0x10FFFF || ($codepoint >= 0xD800 && $codepoint <= 0xDFFF)) {
            return 0xFFFD;
        }

        return $codepoint;
    }

    private static function codepointToUtf8(int $cp): string
    {
        if ($cp <= 0x7F) {
            return chr($cp);
        }
        if ($cp <= 0x7FF) {
            return chr(0xC0 | ($cp >> 6)) . chr(0x80 | ($cp & 0x3F));
        }
        if ($cp <= 0xFFFF) {
            return chr(0xE0 | ($cp >> 12)) . chr(0x80 | (($cp >> 6) & 0x3F)) . chr(0x80 | ($cp & 0x3F));
        }

        return chr(0xF0 | ($cp >> 18)) . chr(0x80 | (($cp >> 12) & 0x3F)) . chr(0x80 | (($cp >> 6) & 0x3F)) . chr(0x80 | ($cp & 0x3F));
    }
}
