<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use Spider\Config\EnvLoader;
use Spider\Config\RuntimeEnvironment;
use Spider\Http\Exception\BadRequestHttpException;
use Spider\Http\Factory\ServerRequestFactory;
use Spider\Http\HttpMethod;
use Spider\Http\LastResortErrorHandler;
use Spider\Http\Message\Response;
use Spider\Http\Message\Stream;
use Spider\Http\Middleware\Api\ApiErrorMiddleware;
use Spider\Http\Middleware\Api\CorsMiddleware;
use Spider\Http\Middleware\Api\JsonBodyMiddleware;
use Spider\Http\Middleware\Api\RateLimitMiddleware;
use Spider\Http\Middleware\CorrelationIdMiddleware;
use Spider\Http\Middleware\CsrfMiddleware;
use Spider\Http\Middleware\ErrorMiddleware;
use Spider\Http\Middleware\FrameMiddleware;
use Spider\Http\Middleware\MiddlewareQueue;
use Spider\Http\Middleware\RequestLogMiddleware;
use Spider\Http\Middleware\RoutingMiddleware;
use Spider\Http\Middleware\SecurityHeadersMiddleware;
use Spider\Http\Middleware\StaticMiddleware;
use Spider\Http\Middleware\TracingMiddleware;
use Spider\Http\Middleware\UnreachableRequestHandler;
use Spider\Http\RateLimit\RateLimiterInterface;
use Spider\Http\ResponseEmitter;
use Spider\Http\StaticFileServer;
use Spider\Observability\ErrorReporting\ErrorReporterInterface;
use Spider\Observability\Tracing\Tracer;
use Spider\Path\PathProvider;
use Spider\Routing\DispatcherInterface;
use Spider\Routing\RouterInterface;
use Spider\Security\Csp\Nonce;
use Spider\Security\Csrf\CsrfTokenManager;

// Fail closed until the environment is known: no error display, and
// anything thrown outside the middleware pipeline (a configuration error
// while the container is built, for example) becomes a generic 500.
$lastResort = new LastResortErrorHandler(false);
$lastResort->applyIniDefaults();
set_exception_handler([$lastResort, 'handle']);

try {
    /** @var \Spider\Container\Container $di */
    $di = require dirname(__DIR__) . '/bootstrap.php';
    $runtime = $di->get(RuntimeEnvironment::class);
    $lastResort = new LastResortErrorHandler($runtime->debug());
    $lastResort->applyIniDefaults();
    set_exception_handler([$lastResort, 'handle']);

    try {
        $request = (new ServerRequestFactory($runtime->trustedProxies()))->fromGlobals();
        // Services such as the session read the resolved request (its scheme) from here.
        $di->set(ServerRequestInterface::class, fn () => $request);
    } catch (BadRequestHttpException $e) {
        // Raised before any middleware runs, so the pipeline's error handlers
        // cannot answer it. Only the fixed message is logged, never request data.
        $di->get(LoggerInterface::class)->warning($e->getMessage());
        (new ResponseEmitter())->emit(
            (new Response(400))
                ->withHeader('Content-Type', 'text/plain; charset=utf-8')
                ->withHeader('X-Content-Type-Options', 'nosniff')
                ->withHeader('Cache-Control', 'no-store')
                ->withBody(Stream::fromString('400 Bad Request'))
        );
        return;
    }
    $isApiRequest = str_starts_with($request->getUri()->getPath(), '/api/');

    // Request tracing is experimental and runs only when spans have a
    // collector to go to; otherwise it would write a span line per request.
    $tracing = EnvLoader::get('OTEL_EXPORTER_OTLP_ENDPOINT', '') !== ''
        ? [new TracingMiddleware($di->get(Tracer::class))]
        : [];

    // The two pipelines are built one at a time — never both — so a web
    // request never resolves API-only services (e.g. the database-backed rate
    // limiter) and vice versa.
    if ($isApiRequest) {
        // The API runs its own pipeline, entirely separate from the web pipeline
        // below: no session, CSRF, CSP, or HTML layout — stateless, token-
        // authenticated, JSON in and out (docs/security-and-api-spec.md §I.2).
        // Errors render as RFC 7807 problem+json instead of HTML/text.
        $corsOrigins = array_values(array_filter(array_map('trim', explode(',', EnvLoader::get('API_CORS_ORIGINS', '')))));

        // SecurityHeadersMiddleware and CorsMiddleware both post-process the
        // response after next() returns, so both sit above ApiErrorMiddleware —
        // otherwise an exception caught below would skip their code and an error
        // response would reach the client with neither security nor CORS
        // headers (the same class of bug fixed in the web pipeline; see
        // MiddlewarePipelineTest).
        $middlewares = [
            new CorrelationIdMiddleware(),
            ...$tracing,
            new RequestLogMiddleware($di->get(LoggerInterface::class), 800),
            new SecurityHeadersMiddleware($di->get(Nonce::class), false),
            new CorsMiddleware($corsOrigins),
            new ApiErrorMiddleware($di->get(LoggerInterface::class), $di->get(ErrorReporterInterface::class)),
            new JsonBodyMiddleware(),
            new RateLimitMiddleware($di->get(RateLimiterInterface::class), except: ['/api/v1/health', '/api/v1/ready']),
            new RoutingMiddleware($di->get(RouterInterface::class), $di->get(DispatcherInterface::class)),
        ];
    } else {
        // Pipeline order is significant. Correlation ID and logging wrap
        // everything. Security headers and the layout wrapper both post-process
        // the response after next(), so both sit above error handling —
        // otherwise a caught exception's response would skip their code and
        // reach the client with neither security headers nor the header/footer
        // layout. Error handling sits above CSRF/routing so it can catch what
        // they throw.
        $middlewares = [
            new CorrelationIdMiddleware(),
            ...$tracing,
            new RequestLogMiddleware($di->get(LoggerInterface::class), 800),
            $di->get(SecurityHeadersMiddleware::class),
            new FrameMiddleware($di->get(PathProvider::class), true, [HttpMethod::GET, HttpMethod::HEAD], ['/login']),
            new ErrorMiddleware($di->get('__error_tpl'), $di->get(LoggerInterface::class), $di->get(ErrorReporterInterface::class), $runtime->debug()),
            new CsrfMiddleware($di->get(CsrfTokenManager::class)),
            new StaticMiddleware($di->get(StaticFileServer::class), $di->get(PathProvider::class)),
            new RoutingMiddleware($di->get(RouterInterface::class), $di->get(DispatcherInterface::class)),
        ];
    }

    $response = (new MiddlewareQueue($middlewares, new UnreachableRequestHandler()))->handle($request);
    (new ResponseEmitter())->emit($response, strtoupper($request->getMethod()) !== 'HEAD');
} catch (\Throwable $e) {
    $lastResort->handle($e);
}
