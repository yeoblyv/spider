<?php

declare(strict_types=1);

namespace Spider\Http;

/**
 * The last line of defence in a front controller: anything thrown outside
 * the middleware pipeline (while the container is built, for example) ends
 * here instead of in PHP's default fatal error output, which shows paths
 * and traces.
 *
 * handle() logs the exception through error_log() and answers with a plain
 * `500 Internal Server Error`; only in debug mode does the body also name the
 * exception. applyIniDefaults() turns off error display unless debugging.
 *
 * @since 1.0.0
 */
final class LastResortErrorHandler
{
    public function __construct(private readonly bool $debug = false)
    {
    }

    /**
     * Shows PHP errors only in debug mode, keeps logging them, and removes the
     * X-Powered-By header. expose_php itself can only be set in php.ini.
     */
    public function applyIniDefaults(): void
    {
        ini_set('display_errors', $this->debug ? '1' : '0');
        ini_set('log_errors', '1');
        ini_set('html_errors', '0');
        if (!headers_sent()) {
            header_remove('X-Powered-By');
        }
    }

    /** Logs $e and answers 500 when headers can still be sent. Never throws. */
    public function handle(\Throwable $e): void
    {
        try {
            error_log(sprintf(
                "Uncaught %s: %s at %s:%d\n%s",
                $e::class,
                $e->getMessage(),
                $e->getFile(),
                $e->getLine(),
                $e->getTraceAsString(),
            ));

            if (headers_sent()) {
                return;
            }
            http_response_code(500);
            header('Content-Type: text/plain; charset=utf-8');
            header('Cache-Control: no-store');

            $body = '500 Internal Server Error';
            if ($this->debug) {
                $body .= sprintf("\n\n%s: %s at %s:%d", $e::class, $e->getMessage(), $e->getFile(), $e->getLine());
            }
            echo $body;
        } catch (\Throwable) {
            // Nothing is left to report to.
        }
    }
}
