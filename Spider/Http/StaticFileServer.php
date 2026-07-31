<?php

declare(strict_types=1);

namespace Spider\Http;

use Psr\Clock\ClockInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Spider\Clock\SystemClock;
use Spider\Http\Exception\ForbiddenHttpException;
use Spider\Http\Factory\StreamFactory;
use Spider\Http\Message\Response;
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
    private ClockInterface $clock;

    public function __construct(?ClockInterface $clock = null)
    {
        $this->clock = $clock ?? new SystemClock();
    }

    public function serve(string $baseDir, ServerRequestInterface $request): ?ResponseInterface
    {
        $baseDir = rtrim($baseDir, DIRECTORY_SEPARATOR);
        $resolved = SafePath::resolveInside($baseDir, $request->getUri()->getPath());
        // Returning null hands the request on to the router (and ultimately 404).
        if ($resolved === null) {
            return null;
        }

        if (is_file($resolved) && is_readable($resolved)) {
            return $this->serveFile($resolved, $request);
        }

        if (is_dir($resolved)) {
            foreach ($this->indexFiles as $name) {
                $idx = rtrim($resolved, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $name;
                if (is_readable($idx)) {
                    return $this->serveFile($idx, $request);
                }
            }
            return null;
        }

        // Extensionless request: try "/about" as "/about.html", ".md", etc.
        $ext = pathinfo($resolved, PATHINFO_EXTENSION);
        if ($ext === '') {
            foreach ($this->noExtTry as $try) {
                $candidate = $resolved . '.' . $try;
                if (is_readable($candidate)) {
                    return $this->serveFile($candidate, $request);
                }
            }
        }

        return null;
    }

    private function serveFile(string $abs, ServerRequestInterface $request): ResponseInterface
    {
        $ext = strtolower(pathinfo($abs, PATHINFO_EXTENSION));

        if (!in_array($ext, $this->staticAllow, true)) {
            throw new ForbiddenHttpException('403 Forbidden: file type is not allowed');
        }

        $mtime = filemtime($abs) ?: $this->clock->now()->getTimestamp();
        $size  = filesize($abs) ?: 0;
        $etag  = 'W/"' . dechex($mtime) . '-' . dechex($size) . '"';
        $lastModified = gmdate('D, d M Y H:i:s', $mtime) . ' GMT';

        $withConditionalHeaders = (new Response())
            // Internal marker only: tells FrameMiddleware this is a served file
            // (not a template needing header/footer decoration); stripped before
            // the response reaches the client.
            ->withHeader('X-Spider-Static-File', '1')
            ->withHeader('ETag', $etag)
            ->withHeader('Last-Modified', $lastModified)
            ->withHeader('Cache-Control', 'public, max-age=604800, immutable')
            ->withHeader('Content-Type', ContentType::fromExtension($ext));

        $ifNoneMatch = $request->getHeaderLine('If-None-Match');
        if ($ifNoneMatch !== '' && trim($ifNoneMatch) === $etag) {
            return $withConditionalHeaders->withStatus(304);
        }

        $ifModifiedSince = $request->getHeaderLine('If-Modified-Since');
        if ($ifModifiedSince !== '' && strtotime($ifModifiedSince) >= $mtime) {
            return $withConditionalHeaders->withStatus(304);
        }

        $resource = fopen($abs, 'rb');
        if ($resource === false) {
            throw new \RuntimeException("Unable to open file: \"{$abs}\"");
        }

        return $withConditionalHeaders
            ->withHeader('Content-Length', (string)$size)
            ->withHeader('Accept-Ranges', 'bytes')
            ->withBody((new StreamFactory())->createStreamFromResource($resource));
    }
}
