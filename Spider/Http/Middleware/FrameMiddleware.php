<?php

declare(strict_types=1);

namespace Spider\Http\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Spider\Http\HttpMethod;
use Spider\Http\Message\Stream;
use Spider\Path\PathProvider;
use Spider\Util\PathPattern;

/**
 * Wraps HTML responses in the shared header/footer layout.
 * Static files (marked by {@see \Spider\Http\StaticFileServer}) and
 * non-HTML content are left untouched.
 */
final class FrameMiddleware implements MiddlewareInterface
{
    private bool $enabled;
    private int $onlyMethods;
    /** @var string[] */
    private array $except;
    private PathProvider $paths;

    /** @param string[] $except */
    public function __construct(PathProvider $paths, bool $enabled = true, int $onlyMethods = HttpMethod::GET, array $except = [])
    {
        $this->paths = $paths;
        $this->enabled = $enabled;
        $this->onlyMethods = $onlyMethods;
        $this->except = $except;
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $method = strtoupper($request->getMethod());
        $mask = [
            'GET' => HttpMethod::GET,
            'POST' => HttpMethod::POST,
            'PUT' => HttpMethod::PUT,
            'DELETE' => HttpMethod::DELETE,
            'PATCH' => HttpMethod::PATCH,
        ][$method] ?? 0;

        $path = rtrim($request->getUri()->getPath(), '/') ?: '/';
        $should = $this->enabled
            && (($this->onlyMethods & $mask) !== 0)
            && !PathPattern::any($this->except, $path);

        $response = $handler->handle($request);

        $isStaticFile = $response->hasHeader('X-Spider-Static-File');
        if ($isStaticFile) {
            $response = $response->withoutHeader('X-Spider-Static-File');
        }

        $ctype = $response->getHeaderLine('Content-Type');
        if ($should && !$isStaticFile && stripos($ctype, 'text/html') === 0) {
            $response = $this->wrap($response);
        }

        return $response;
    }

    private function wrap(ResponseInterface $response): ResponseInterface
    {
        $header = $this->paths->getBasePath('public') . '/header.php';
        $footer = $this->paths->getBasePath('public') . '/footer.php';

        $body = (string)$response->getBody();
        if (is_readable($header)) {
            $body = $this->renderFile($header) . $body;
        }
        if (is_readable($footer)) {
            $body .= $this->renderFile($footer);
        }

        return $response->withBody(Stream::fromString($body));
    }

    private function renderFile(string $file): string
    {
        $level = ob_get_level();
        ob_start();
        try {
            include $file;

            return (string)ob_get_clean();
        } catch (\Throwable $e) {
            // Discard the partial output and any buffer the file left open.
            while (ob_get_level() > $level) {
                ob_end_clean();
            }

            throw $e;
        }
    }
}
