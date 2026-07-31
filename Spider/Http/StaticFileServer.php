<?php

declare(strict_types=1);

namespace Spider\Http;

use Spider\Http\Exception\ForbiddenHttpException;
use Spider\Path\SafePath;

/**
 * Resolves and serves files from a base directory with conditional-request
 * (ETag / Last-Modified) support.
 *
 * Serves bytes only, never executes code: PHP handlers are reached exclusively
 * through explicit routes (see {@see \Spider\Routing\HandlerType::SERVER}), so
 * a file dropped into a served directory can never run as a script.
 */
final class StaticFileServer implements StaticFileServerInterface
{
    /** @var string[] */
    private array $staticAllow = [
        'html',
        'htm',
        'css',
        'js',
        'mjs',
        'json',
        'jsonld',
        'map',
        'svg',
        'png',
        'jpg',
        'jpeg',
        'gif',
        'webp',
        'ico',
        'txt',
        'md',
        'pdf',
        'woff',
        'woff2',
        'ttf',
        'wasm',
        'mp4',
        'webm',
        'csv',
        'zip',
        'xml',
    ];
    /** @var string[] */
    private array $indexFiles = ['index.html', 'index.htm', 'index.md'];
    /** @var string[] */
    private array $noExtTry   = ['html', 'htm', 'md'];

    public function serve(string $baseDir, string $requestPath, ResponseInterface $response): bool
    {
        $baseDir = rtrim($baseDir, DIRECTORY_SEPARATOR);
        $resolved = SafePath::resolveInside($baseDir, $requestPath);
        // Returning false hands the request on to the router (and ultimately 404).
        if ($resolved === null) {
            return false;
        }

        if (is_file($resolved) && is_readable($resolved)) {
            return $this->serveFile($resolved, $response);
        }

        if (is_dir($resolved)) {
            foreach ($this->indexFiles as $name) {
                $idx = rtrim($resolved, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $name;
                if (is_readable($idx)) {
                    return $this->serveFile($idx, $response);
                }
            }
            return false;
        }

        // Extensionless request: try "/about" as "/about.html", ".md", etc.
        $ext = pathinfo($resolved, PATHINFO_EXTENSION);
        if ($ext === '') {
            foreach ($this->noExtTry as $try) {
                $candidate = $resolved . '.' . $try;
                if (is_readable($candidate)) {
                    return $this->serveFile($candidate, $response);
                }
            }
        }

        return false;
    }

    private function serveFile(string $abs, ResponseInterface $response): bool
    {
        $ext = strtolower(pathinfo($abs, PATHINFO_EXTENSION));

        if (!in_array($ext, $this->staticAllow, true)) {
            throw new ForbiddenHttpException('403 Forbidden: file type is not allowed');
        }

        $mtime = filemtime($abs) ?: time();
        $size  = filesize($abs) ?: 0;
        $etag  = 'W/"' . dechex($mtime) . '-' . dechex($size) . '"';
        $lm    = gmdate('D, d M Y H:i:s', $mtime) . ' GMT';

        $inm = $_SERVER['HTTP_IF_NONE_MATCH'] ?? null;
        $ims = $_SERVER['HTTP_IF_MODIFIED_SINCE'] ?? null;

        if ($inm && trim($inm) === $etag) {
            $response->setStatus(304)
                ->setHeader('ETag', $etag)
                ->setHeader('Last-Modified', $lm)
                ->setHeader('Cache-Control', 'public, max-age=604800, immutable')
                ->setHeader('Content-Type', ContentType::fromExtension($ext));
            return true;
        }
        if ($ims && strtotime($ims) >= $mtime) {
            $response->setStatus(304)
                ->setHeader('ETag', $etag)
                ->setHeader('Last-Modified', $lm)
                ->setHeader('Cache-Control', 'public, max-age=604800, immutable')
                ->setHeader('Content-Type', ContentType::fromExtension($ext));
            return true;
        }

        $response
            ->setHeader('Content-Type', ContentType::fromExtension($ext))
            ->setHeader('Content-Length', (string)$size)
            ->setHeader('ETag', $etag)
            ->setHeader('Last-Modified', $lm)
            ->setHeader('Cache-Control', 'public, max-age=604800, immutable')
            ->setHeader('Accept-Ranges', 'bytes')
            ->sendFile($abs);

        return true;
    }
}
