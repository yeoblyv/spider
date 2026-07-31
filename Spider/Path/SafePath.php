<?php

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
     */
    public static function resolveInside(string $baseDir, string $requestPath): ?string
    {
        $req = parse_url($requestPath, PHP_URL_PATH) ?? '/';
        $req = str_replace('\\', '/', $req);
        if (strpos($req, "\0") !== false) return null;

        $rel = ltrim($req, '/');

        // Reject any parent-directory traversal segment.
        if (preg_match('#(^|/)\\.\\.(?:/|$)#', $rel)) return null;

        $candidate = rtrim($baseDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);

        $realBase = realpath($baseDir);
        // The target may not exist yet, so fall back to the raw candidate.
        $realCand = realpath($candidate) ?: $candidate;

        if ($exists = file_exists($realCand)) {
            if (strpos($realCand, $realBase) !== 0) return null;
        } else {
            // Non-existent path: compare normalized strings instead of realpath.
            $normCand = self::normalize($candidate);
            if (strpos($normCand, self::normalize($realBase)) !== 0) return null;
        }
        return $candidate;
    }

    private static function normalize(string $p): string
    {
        $p = str_replace(['\\', '//'], ['/', '/'], $p);
        return rtrim($p, '/');
    }
}
