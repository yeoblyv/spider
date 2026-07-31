<?php

declare(strict_types=1);

namespace Spider\Http\Middleware;

use Spider\Http\Exception\HttpException;
use Spider\Http\RequestInterface;
use Spider\Http\ResponseInterface;
use Spider\Log\LoggerInterface;
use Throwable;

/**
 * Catches exceptions from downstream middleware and renders an error response.
 *
 * Application-thrown {@see HttpException}s map to their status code; any other
 * Throwable becomes a 500. A per-status template is used when available,
 * otherwise a plain-text body is returned.
 */
final class ErrorMiddleware implements MiddlewareInterface
{
    /** @var array<int,string> status => template path */
    private array $tplMap;
    private ?LoggerInterface $log;

    /**
     * @param array<int,string> $templates e.g. [404 => '/path/404.php', 500 => '/path/500.php']
     */
    public function __construct(?array $templates = null, ?LoggerInterface $logger = null)
    {
        $this->tplMap = $templates ?? [];
        $this->log    = $logger;
    }

    public function handle(RequestInterface $req, ResponseInterface $res, callable $next): ResponseInterface
    {
        try {
            return $next($req, $res);
        } catch (HttpException $e) {
            if ($this->log) {
                $lvl = $e->getStatusCode() >= 500 ? 'error' : 'warning';
                $this->log->{$lvl}('HttpException {code}: {msg}', [
                    'code' => $e->getStatusCode(),
                    'msg'  => $e->getMessage(),
                ]);
            }

            $status = $e->getStatusCode();
            $res->setStatus($status)->setHeader('X-Status-Code', (string)$status);

            foreach ($e->getHeaders() as $h => $v) {
                $res->setHeader($h, $v);
            }

            $tpl = $this->tplMap[$status] ?? null;
            if ($tpl && is_readable($tpl)) {
                $res->render($tpl, ['e' => $e]);
            } else {
                $res->setHeader('Content-Type', 'text/plain; charset=utf-8')
                    ->write($e->getMessage() ?: ($status . ' Error'));
            }
            return $res;
        } catch (Throwable $e) {
            if ($this->log) {
                $this->log->error('Unhandled exception: {msg}', [
                    'msg' => $e->getMessage(),
                    'exception' => [
                        'type' => get_class($e),
                        'code' => $e->getCode(),
                        'file' => $e->getFile(),
                        'line' => $e->getLine(),
                        'trace' => $e->getTraceAsString(),
                    ],
                ]);
            } else {
                error_log('[Spider] Uncaught: ' . $e->getMessage() . "\n" . $e->getTraceAsString());
            }

            $status = 500;
            $res->setStatus($status)->setHeader('X-Status-Code', '500');

            $tpl = $this->tplMap[$status] ?? null;
            if ($tpl && is_readable($tpl)) {
                $res->render($tpl, ['e' => $e]);
            } else {
                $res->setHeader('Content-Type', 'text/plain; charset=utf-8')
                    ->write('500 Internal Server Error');
            }
            return $res;
        }
    }
}
