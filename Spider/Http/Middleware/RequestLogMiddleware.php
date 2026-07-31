<?php

declare(strict_types=1);

namespace Spider\Http\Middleware;

use Spider\Http\RequestInterface;
use Spider\Http\ResponseInterface;
use Spider\Log\LoggerInterface;
use Spider\Log\LogLevel;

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

    public function handle(RequestInterface $req, ResponseInterface $res, callable $next): ResponseInterface
    {
        $t0 = microtime(true);
        $method = strtoupper($req->getMethod());
        $path   = $req->getPath();

        $resp = $next($req, $res);

        $ms = (int) round((microtime(true) - $t0) * 1000);

        $level = LogLevel::INFO;
        $bodyLen = strlen($resp->getBody());
        if ($resp->isFileResponse()) {
            $bodyLen = (int)($resp->getHeader('Content-Length') ?? 0);
        }

        // X-Status-Code is set by ErrorMiddleware; use it to classify severity.
        $st = $resp->getHeader('X-Status-Code');
        if ($st !== null) {
            $code = (int)$st;
            if ($code >= 500) {
                $level = LogLevel::ERROR;
            } elseif ($code >= 400) {
                $level = LogLevel::WARNING;
            }
        }

        if ($ms >= $this->slowMs && $level === LogLevel::INFO) {
            $level = LogLevel::NOTICE;
        }

        $this->log->log($level, '{method} {path} -> {len}b in {ms}ms', [
            'method' => $method,
            'path' => $path,
            'ms' => $ms,
            'len' => $bodyLen,
        ]);
        return $resp;
    }
}
