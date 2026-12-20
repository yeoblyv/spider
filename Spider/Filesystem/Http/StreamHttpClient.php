<?php

declare(strict_types=1);

namespace Spider\Filesystem\Http;

/**
 * {@see HttpClientInterface} over PHP's built-in `http`/`https` stream wrapper — no curl extension or Guzzle/PSR-18 client dependency, the same "no heavy dependency" call made for {@see \Spider\Mail\Smtp\StreamSmtpConnection}.
 *
 * @experimental Outside the SemVer promise; may change in a 1.x minor
 *     release. See docs/architecture/stability.md.
 */
final class StreamHttpClient implements HttpClientInterface
{
    public function request(string $method, string $url, array $headers, string $body): HttpResponse
    {
        $headerLines = [];
        foreach ($headers as $name => $value) {
            $headerLines[] = "{$name}: {$value}";
        }

        $context = stream_context_create([
            'http' => [
                'method' => $method,
                'header' => implode("\r\n", $headerLines),
                'content' => $body,
                'ignore_errors' => true,
                'protocol_version' => 1.1,
            ],
        ]);

        // Populated as a side effect of file_get_contents() against the
        // http(s) wrapper — initialized here so a request that fails before
        // ever reaching the server still leaves it in a defined state.
        $http_response_header = [];

        $responseBody = @file_get_contents($url, false, $context);
        if ($responseBody === false) {
            throw new \RuntimeException("Could not send {$method} request to \"{$url}\".");
        }

        $statusLine = $http_response_header[0] ?? 'HTTP/1.1 0';
        preg_match('#^HTTP/\S+\s+(\d+)#', $statusLine, $matches);
        $statusCode = isset($matches[1]) ? (int)$matches[1] : 0;

        $responseHeaders = [];
        foreach (array_slice($http_response_header, 1) as $line) {
            if (str_contains($line, ':')) {
                [$name, $value] = explode(':', $line, 2);
                $responseHeaders[strtolower(trim($name))] = trim($value);
            }
        }

        return new HttpResponse($statusCode, $responseHeaders, $responseBody);
    }
}
