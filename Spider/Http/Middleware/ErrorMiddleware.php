<?php

declare(strict_types=1);

namespace Spider\Http\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;
use Spider\Http\Exception\HttpException;
use Spider\Http\Message\Response;
use Spider\Http\Message\Stream;
use Spider\Observability\ErrorReporting\ErrorReporterInterface;
use Spider\Observability\ErrorReporting\NullErrorReporter;
use Spider\Security\Auth\AuthenticationException;
use Spider\Security\Authorization\AuthorizationException;
use Spider\Security\Token\TokenException;
use Spider\Validation\ValidationException;
use Throwable;

/**
 * Catches exceptions from downstream middleware and renders an error response.
 *
 * Application-thrown {@see HttpException}s map to their status code.
 * Authentication and token failures become 401, authorization failures 403
 * and validation failures 422; their messages are never shown. Any other
 * Throwable becomes a 500. A per-status template is used when available,
 * otherwise a plain-text body is returned. Only a truly unexpected
 * Throwable is forwarded to $reporter — an HttpException is an expected,
 * handled condition, not the kind of error an external tracker needs to know about.
 */
final class ErrorMiddleware implements MiddlewareInterface
{
    /** @var array<int,string> status => template path */
    private array $tplMap;
    private ?LoggerInterface $log;
    private ErrorReporterInterface $reporter;

    /**
     * @param array<int,string> $templates e.g. [404 => '/path/404.php', 500 => '/path/500.php']
     * @param bool $debug Append the exception class, message and location to the plain-text 500
     *                    body (used only when no 500 template exists). Never enable in production.
     */
    public function __construct(
        ?array $templates = null,
        ?LoggerInterface $logger = null,
        ?ErrorReporterInterface $reporter = null,
        private readonly bool $debug = false,
    ) {
        $this->tplMap = $templates ?? [];
        $this->log    = $logger;
        $this->reporter = $reporter ?? new NullErrorReporter();
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        try {
            return $handler->handle($request);
        } catch (AuthenticationException | TokenException $e) {
            return $this->rejected($e, 401, '401 Unauthorized');
        } catch (AuthorizationException $e) {
            return $this->rejected($e, 403, '403 Forbidden');
        } catch (ValidationException $e) {
            return $this->rejected($e, 422, '422 Unprocessable Entity');
        } catch (HttpException $e) {
            if ($this->log) {
                $level = $e->getStatusCode() >= 500 ? 'error' : 'warning';
                $this->log->{$level}('HttpException {code}: {msg}', [
                    'code' => $e->getStatusCode(),
                    'msg'  => $e->getMessage(),
                ]);
            }

            $status = $e->getStatusCode();
            $response = new Response($status);
            foreach ($e->getHeaders() as $name => $value) {
                $response = $response->withHeader($name, $value);
            }

            return $this->render($response, $status, ['e' => $e]) ?? $response
                ->withHeader('Content-Type', 'text/plain; charset=utf-8')
                ->withBody(Stream::fromString($e->getMessage() ?: ($status . ' Error')));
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
            $this->reporter->report($e, ['request_path' => $request->getUri()->getPath()]);

            $status = 500;
            $response = new Response($status);

            return $this->render($response, $status, ['e' => $e]) ?? $response
                ->withHeader('Content-Type', 'text/plain; charset=utf-8')
                ->withBody(Stream::fromString('500 Internal Server Error' . ($this->debug
                    ? sprintf("\n\n%s: %s at %s:%d", $e::class, $e->getMessage(), $e->getFile(), $e->getLine())
                    : '')));
        }
    }

    /**
     * An expected rejection (authentication, authorization, validation):
     * logged at warning without its message, never reported, answered with
     * the status template or a fixed plain-text body.
     */
    private function rejected(Throwable $e, int $status, string $body): ResponseInterface
    {
        $this->log?->warning('Request rejected: {type}', ['type' => $e::class]);
        $response = new Response($status);

        return $this->render($response, $status, ['e' => $e]) ?? $response
            ->withHeader('Content-Type', 'text/plain; charset=utf-8')
            ->withBody(Stream::fromString($body));
    }

    /** @param array<string, mixed> $data */
    private function render(ResponseInterface $response, int $status, array $data): ?ResponseInterface
    {
        $tpl = $this->tplMap[$status] ?? null;
        if ($tpl === null || !is_readable($tpl)) {
            return null;
        }

        $level = ob_get_level();
        ob_start();
        try {
            extract($data, EXTR_SKIP);
            include $tpl;
            $html = (string)ob_get_clean();
        } catch (\Throwable $e) {
            // Discard the partial page and any buffer the template left open.
            while (ob_get_level() > $level) {
                ob_end_clean();
            }

            throw $e;
        }

        return $response
            ->withHeader('Content-Type', 'text/html; charset=utf-8')
            ->withBody(Stream::fromString($html));
    }
}
