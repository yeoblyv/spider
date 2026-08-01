<?php

declare(strict_types=1);

namespace Spider\Http\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;

/**
 * Logs one line per request with method, path, response size and duration.
 * The log level is derived from the response status; requests slower than the
 * configured threshold are raised to NOTICE.
 */
final class RequestLogMiddleware implements MiddlewareInterface
{
    private LoggerInterface $log;
    private int $slowMs;

    public function __construct(LoggerInterface $logger, int $slowThresholdMs = 800)
    {
        $this->log = $logger;
        $this->slowMs = $slowThresholdMs;
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $t0 = microtime(true);
        $method = strtoupper($request->getMethod());
        $path   = $request->getUri()->getPath();

        $response = $handler->handle($request);

        $ms = (int) round((microtime(true) - $t0) * 1000);

        $level = LogLevel::INFO;
        $bodyLen = $response->getBody()->getSize() ?? strlen((string)$response->getBody());

        $code = $response->getStatusCode();
        if ($code >= 500) {
            $level = LogLevel::ERROR;
        } elseif ($code >= 400) {
            $level = LogLevel::WARNING;
        }

        if ($ms >= $this->slowMs && $level === LogLevel::INFO) {
            $level = LogLevel::NOTICE;
        }

        $this->log->log($level, '{method} {path} -> {len}b in {ms}ms', [
            'method' => $method,
            'path' => $path,
            'ms' => $ms,
            'len' => $bodyLen,
            'correlation_id' => $request->getAttribute(CorrelationIdMiddleware::ATTRIBUTE),
        ]);
        return $response;
    }
}
