<?php

declare(strict_types=1);

namespace Spider\Http\Middleware\Api;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;
use Spider\Http\Exception\HttpException;
use Spider\Http\Message\Response;
use Spider\Http\ProblemDetails;
use Spider\Observability\ErrorReporting\ErrorReporterInterface;
use Spider\Observability\ErrorReporting\NullErrorReporter;
use Spider\Security\Auth\AuthenticationException;
use Spider\Security\Authorization\AuthorizationException;
use Spider\Security\Token\TokenException;
use Spider\Validation\ValidationException;
use Throwable;

/**
 * The API pipeline's error boundary: renders exceptions as RFC 7807
 * `application/problem+json`, in place of {@see \Spider\Http\Middleware\ErrorMiddleware}'s
 * HTML/text (docs/security-and-api-spec.md §I.6). An unexpected exception's
 * message, file, and trace go only to the logger — the client gets a
 * generic "Internal Server Error", never internals or SQL text. Only a
 * truly unexpected Throwable is forwarded to $reporter — an HttpException
 * or ValidationException is an expected, handled condition, not the kind of
 * error an external tracker needs to know about.
 */
final class ApiErrorMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly ?LoggerInterface $log = null,
        private readonly ErrorReporterInterface $reporter = new NullErrorReporter(),
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        try {
            return $handler->handle($request);
        } catch (ValidationException $e) {
            return (new ProblemDetails(
                status: 422,
                title: 'Unprocessable Entity',
                detail: 'The request failed validation.',
                extensions: ['errors' => $e->errors],
            ))->toResponse();
        } catch (AuthenticationException | TokenException $e) {
            $this->logSecurityRejection($e);

            return (new ProblemDetails(401, 'Unauthorized', 'Authentication required.'))
                ->toResponse()
                ->withHeader('WWW-Authenticate', 'Bearer');
        } catch (AuthorizationException $e) {
            $this->logSecurityRejection($e);

            return (new ProblemDetails(403, 'Forbidden', 'Forbidden.'))->toResponse();
        } catch (HttpException $e) {
            $this->logHttpException($e);

            $response = (new ProblemDetails($e->getStatusCode(), $this->titleFor($e->getStatusCode()), $e->getMessage() ?: null))->toResponse();
            foreach ($e->getHeaders() as $name => $value) {
                $response = $response->withHeader($name, $value);
            }

            return $response;
        } catch (Throwable $e) {
            $this->logUnhandled($e);
            $this->reporter->report($e, ['request_path' => $request->getUri()->getPath()]);

            return (new ProblemDetails(500, 'Internal Server Error'))->toResponse();
        }
    }

    private function logHttpException(HttpException $e): void
    {
        if ($this->log === null) {
            return;
        }

        $level = $e->getStatusCode() >= 500 ? 'error' : 'warning';
        $this->log->{$level}('HttpException {code}: {msg}', ['code' => $e->getStatusCode(), 'msg' => $e->getMessage()]);
    }

    /** An expected rejection: logged without its message, never reported. */
    private function logSecurityRejection(Throwable $e): void
    {
        $this->log?->warning('Request rejected: {type}', ['type' => $e::class]);
    }

    private function logUnhandled(Throwable $e): void
    {
        if ($this->log === null) {
            return;
        }

        $this->log->error('Unhandled exception: {msg}', [
            'msg' => $e->getMessage(),
            'exception' => [
                'type' => $e::class,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ],
        ]);
    }

    private function titleFor(int $status): string
    {
        $phrase = (new Response($status))->getReasonPhrase();

        return $phrase !== '' ? $phrase : 'Error';
    }
}
