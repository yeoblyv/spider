<?php

declare(strict_types=1);

namespace Spider\Util;

/**
 * Simple glob path matching, e.g. "/admin/*", "/assets/**", "/login".
 *  - `*`  matches a single path segment
 *  - `**` matches any number of segments
 */
final class PathPattern
{
    /** @param string[] $patterns */
    public static function any(array $patterns, string $path): bool
    {
        foreach ($patterns as $p) {
            if (self::match($p, $path)) {
                return true;
            }
        }
        return false;
    }

    public static function match(string $pattern, string $path): bool
    {
        $pattern = rtrim($pattern, '/');
        $path    = rtrim($path, '/');

        $re = preg_quote($pattern, '#');
        $re = str_replace('\*\*', '.*', $re);
        $re = str_replace('\*', '[^/]+', $re);

        return (bool) preg_match('#^' . $re . '$#', $path);
    }
}
