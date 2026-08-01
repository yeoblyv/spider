<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use App\Controllers\SearchController;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;
use Spider\Clock\SystemClock;
use Spider\Config\EnvLoader;
use Spider\Config\FileConfig;
use Spider\Config\Parser\IniParser;
use Spider\Config\Parser\JsonParser;
use Spider\Container\Container;
use Spider\Database\DatabaseInterface;
use Spider\Database\MySQL\Connection as MySqlConnection;
use Spider\Http\Factory\ServerRequestFactory;
use Spider\Http\Health\HealthController;
use Spider\Http\HttpMethod;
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
use Spider\Http\RateLimit\DatabaseRateLimiter;
use Spider\Http\RateLimit\RateLimiterInterface;
use Spider\Http\ResponseEmitter;
use Spider\Http\StaticFileServer;
use Spider\Log\FileLogger;
use Spider\Observability\ErrorReporting\ErrorReporterInterface;
use Spider\Observability\ErrorReporting\LogErrorReporter;
use Spider\Observability\Tracing\LogSpanExporter;
use Spider\Observability\Tracing\OtlpHttpSpanExporter;
use Spider\Observability\Tracing\Tracer;
use Spider\Path\PathProvider;
use Spider\Routing\Dispatcher;
use Spider\Routing\HandlerType;
use Spider\Routing\Route;
use Spider\Routing\RouteCollection;
use Spider\Routing\Router;
use Spider\Security\Csp\Nonce;

EnvLoader::load(__DIR__ . '/.env');

// APP_ENV drives the log channel/threshold split: dev keeps full detail
// (including SQL text), prod stays at WARNING+ so query parameters are never
// written to disk.
$appEnv = EnvLoader::get('APP_ENV', 'dev');
$logLevel = EnvLoader::get('LOG_LEVEL', $appEnv === 'prod' ? LogLevel::WARNING : LogLevel::DEBUG);

$di = new Container();

$di->set(ClockInterface::class, fn () => new SystemClock());

$di->set(PathProvider::class, function () {
    $p = new PathProvider();
    $p->setBasePath('public', __DIR__ . '/Public');
    $p->setBasePath('private', __DIR__ . '/Private');
    $p->setBasePath('configs', __DIR__ . '/Private/Configs');
    $p->setBasePath('plugins', __DIR__ . '/Private/Plugins');
    return $p;
});

$di->set(FileConfig::class, function ($c) {
    /** @var \Spider\Path\PathProvider $paths */
    $paths = $c->get(PathProvider::class);
    $dir = $paths->getBasePath('configs');
    return new FileConfig([$dir . '/config.ini', $dir . '/conf.json'], [new IniParser(), new JsonParser()]);
});

$di->set(LoggerInterface::class, function ($c) use ($appEnv, $logLevel) {
    /** @var \Spider\Path\PathProvider $paths */
    $paths = $c->get(PathProvider::class);
    $logDir = $paths->getBasePath('private') . '/Logs';
    /** @var \Psr\Clock\ClockInterface $clock */
    $clock = $c->get(ClockInterface::class);
    return new FileLogger($logDir, "{$appEnv}.spider", $logLevel, $clock);
});

$di->set(DatabaseInterface::class, function ($c) {
    /** @var \Spider\Config\FileConfig $conf */
    $conf = $c->get(FileConfig::class);
    /** @var \Psr\Log\LoggerInterface $logger */
    $logger = $c->get(LoggerInterface::class);

    $cfg = $conf->get('mysql');

    // The password never has a config-file fallback: it comes from the
    // environment only, so it can never re-enter a versioned config file.
    return new MySqlConnection(
        EnvLoader::get('DB_HOST', $cfg['host'] ?? '127.0.0.1'),
        EnvLoader::get('DB_NAME', $cfg['name'] ?? 'spider'),
        EnvLoader::get('DB_USER', $cfg['user'] ?? 'root'),
        EnvLoader::get('DB_PASS', ''),
        (int)EnvLoader::get('DB_PORT', $cfg['port'] ?? 3306),
        $logger
    );
});

$di->set(StaticFileServer::class, fn ($c) => new StaticFileServer($c->get(ClockInterface::class)));

$di->set(RateLimiterInterface::class, fn ($c) => new DatabaseRateLimiter($c->get(DatabaseInterface::class), $c->get(ClockInterface::class)));

// Logs at CRITICAL by default — a real error-tracking service (Sentry and
// similar) is a drop-in replacement behind the same interface.
$di->set(ErrorReporterInterface::class, fn ($c) => new LogErrorReporter($c->get(LoggerInterface::class)));

// OTEL_EXPORTER_OTLP_ENDPOINT is the standard OpenTelemetry env var name,
// honored here without depending on the OpenTelemetry SDK itself (see
// Spider\Observability\Tracing\OtlpHttpSpanExporter). Unset in dev: spans
// go to the application log instead of nowhere.
$di->set(Tracer::class, function ($c) {
    /** @var \Psr\Log\LoggerInterface $logger */
    $logger = $c->get(LoggerInterface::class);
    $otlpEndpoint = EnvLoader::get('OTEL_EXPORTER_OTLP_ENDPOINT', '');

    $exporter = $otlpEndpoint !== ''
        ? new OtlpHttpSpanExporter($otlpEndpoint, EnvLoader::get('OTEL_SERVICE_NAME', 'spider'), $logger)
        : new LogSpanExporter($logger);

    /** @var \Psr\Clock\ClockInterface $clock */
    $clock = $c->get(ClockInterface::class);
    return new Tracer($clock, $exporter);
});

$di->set(RouteCollection::class, function ($c) {
    /** @var \Spider\Path\PathProvider $paths */
    $paths = $c->get(PathProvider::class);
    $public = $paths->getBasePath('public');

    $routes = new RouteCollection();

    $routes->add(new Route(HttpMethod::GET, '/login', HandlerType::SERVER, $public . '/login.php'));
    $routes->add(new Route(HttpMethod::POST, '/login', HandlerType::SERVER, $public . '/login.post.php'));

    $routes->add(Route::controller(HttpMethod::GET, '/search', SearchController::class, 'index'));

    // Own pipeline (see $apiMiddlewares below): no session, CSRF, or CSP —
    // token-authenticated and stateless (docs/security-and-api-spec.md §I.2).
    $routes->group('/api/v1', function (RouteCollection $api) {
        $api->add(Route::controller(HttpMethod::GET, '/health', HealthController::class, 'health'));
        $api->add(Route::controller(HttpMethod::GET, '/ready', HealthController::class, 'ready'));
        $api->add(Route::controller(HttpMethod::GET, '/search', SearchController::class, 'api'));
    });

    return $routes;
});

$di->set(Router::class, fn ($c) => new Router($c->get(RouteCollection::class)));

// Shared per-request instance: the header emitted by SecurityHeadersMiddleware
// and the value templates render must be the identical nonce.
$di->set(Nonce::class, fn () => new Nonce());

$di->set(Dispatcher::class, fn ($c) => new Dispatcher(fn (string $class) => $c->get($class), null, $c->get(Nonce::class)));

$di->set(SecurityHeadersMiddleware::class, fn ($c) => new SecurityHeadersMiddleware(
    $c->get(Nonce::class),
    true,
    "default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; script-src 'self' 'unsafe-inline'; base-uri 'self'; frame-ancestors 'self'"
));

$di->set('__error_tpl', function ($c) {
    /** @var \Spider\Path\PathProvider $paths */
    $paths = $c->get(PathProvider::class);
    return [
        '404' => $paths->getBasePath('public') . '/errors/404.php',
    ];
});

$request = (new ServerRequestFactory())->fromGlobals();
$isApiRequest = str_starts_with($request->getUri()->getPath(), '/api/');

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
        new TracingMiddleware($di->get(Tracer::class)),
        new RequestLogMiddleware($di->get(LoggerInterface::class), 800),
        new SecurityHeadersMiddleware($di->get(Nonce::class), false),
        new CorsMiddleware($corsOrigins),
        new ApiErrorMiddleware($di->get(LoggerInterface::class), $di->get(ErrorReporterInterface::class)),
        new JsonBodyMiddleware(),
        new RateLimitMiddleware($di->get(RateLimiterInterface::class), except: ['/api/v1/health']),
        new RoutingMiddleware($di->get(Router::class), $di->get(Dispatcher::class)),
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
        new TracingMiddleware($di->get(Tracer::class)),
        new RequestLogMiddleware($di->get(LoggerInterface::class), 800),
        $di->get(SecurityHeadersMiddleware::class),
        new FrameMiddleware($di->get(PathProvider::class), true, HttpMethod::GET, ['/login']),
        new ErrorMiddleware($di->get('__error_tpl'), $di->get(LoggerInterface::class), $di->get(ErrorReporterInterface::class)),
        new CsrfMiddleware(),
        new StaticMiddleware($di->get(StaticFileServer::class), $di->get(PathProvider::class)),
        new RoutingMiddleware($di->get(Router::class), $di->get(Dispatcher::class)),
    ];
}

$response = (new MiddlewareQueue($middlewares, new UnreachableRequestHandler()))->handle($request);
(new ResponseEmitter())->emit($response);
