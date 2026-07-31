<?php

declare(strict_types=1);

namespace Spider\Http;

class Request implements RequestInterface
{
    private string $method;
    private string $path;
    /** @var array<string, mixed> */
    private array $queryParams;

    public function __construct()
    {
        $this->method = isset($_SERVER['REQUEST_METHOD'])
            ? strtoupper($_SERVER['REQUEST_METHOD'])
            : 'GET';

        $uri = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/';
        $parsedPath = parse_url($uri, PHP_URL_PATH) ?? '/';

        $this->queryParams = $_GET;

        // Strip the front-controller base path so routing works when the app is
        // installed in a subdirectory rather than at the document root.
        $scriptName = isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '';
        $baseUri = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
        if ($baseUri !== '' && $baseUri !== '/' && strpos($parsedPath, $baseUri) === 0) {
            $parsedPath = substr($parsedPath, strlen($baseUri));
        }

        $this->path = ($parsedPath === '' ? '/' : $parsedPath);
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    /** @return array<string, mixed> */
    public function getQueryParams(): array
    {
        return $this->queryParams;
    }
}
