<?php

declare(strict_types=1);

namespace Spider\Path;

/**
 * Path traversal guard for user-supplied request paths.
 */
final class SafePath
{
    /**
     * Join $baseDir with $requestPath and confirm the result stays inside
     * $baseDir. Returns the absolute path, or null if it escapes the base or
     * contains an illegal sequence.
     *
     * $requestPath is a path, not a URL: '?', '#' and leading slashes are
     * ordinary characters, so '//x/a.css' means 'x/a.css' inside the base.
     * A ':' is refused on every OS, because on Windows it addresses an NTFS
     * alternate data stream ('index.php::$DATA') rather than a file.
     *
     * @since 1.0.0
     */
    public static function resolveInside(string $baseDir, string $requestPath): ?string
    {
        if (strpos($requestPath, "\0") !== false) {
            return null;
        }

        $rel = ltrim(str_replace('\\', '/', $requestPath), '/');

        if (str_contains($rel, ':')) {
            return null;
        }

        // Reject any parent-directory traversal segment.
        if (preg_match('#(^|/)\\.\\.(?:/|$)#', $rel)) {
            return null;
        }

        $realBase = realpath($baseDir);
        if ($realBase === false) {
            // The base itself doesn't exist (or isn't reachable) — nothing can safely resolve inside it.
            return null;
        }

        // Built from the *canonicalized* base, not the raw $baseDir the
        // caller passed in — on a platform where a raw path and its
        // realpath() differ (macOS's /tmp -> /private/tmp symlink, a
        // Windows short 8.3-style path from sys_get_temp_dir() versus
        // realpath()'s long form), comparing a candidate built from the raw
        // base against a canonicalized base would false-positive as
        // "escapes the root" for a perfectly legitimate path.
        $candidate = rtrim($realBase, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
        // The target may not exist yet, so fall back to the raw candidate.
        $realCand = realpath($candidate) ?: $candidate;

        if ($exists = file_exists($realCand)) {
            if (strpos($realCand, $realBase) !== 0) {
                return null;
            }
        } else {
            // Non-existent path: compare normalized strings instead of realpath.
            $normCand = self::normalize($candidate);
            if (strpos($normCand, self::normalize($realBase)) !== 0) {
                return null;
            }
        }
        return $candidate;
    }

    private static function normalize(string $p): string
    {
        $p = str_replace(['\\', '//'], ['/', '/'], $p);
        return rtrim($p, '/');
    }
}
