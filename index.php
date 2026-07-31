<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use App\Controllers\SearchController;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;
use Spider\Config\EnvLoader;
use Spider\Config\FileConfig;
use Spider\Config\Parser\IniParser;
use Spider\Config\Parser\JsonParser;
use Spider\Container\Container;
use Spider\Database\DatabaseInterface;
use Spider\Database\MySQL\Connection as MySqlConnection;
use Spider\Http\HttpMethod;
use Spider\Http\Middleware\CsrfMiddleware;
use Spider\Http\Middleware\ErrorMiddleware;
use Spider\Http\Middleware\FrameMiddleware;
use Spider\Http\Middleware\RequestLogMiddleware;
use Spider\Http\Middleware\RoutingMiddleware;
use Spider\Http\Middleware\SecurityHeadersMiddleware;
use Spider\Http\Middleware\StaticMiddleware;
use Spider\Http\Request;
use Spider\Http\Response;
use Spider\Http\StaticFileServer;
use Spider\Log\FileLogger;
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
    return new FileLogger($logDir, "{$appEnv}.spider", $logLevel);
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

$di->set(Request::class, fn () => new Request(), false);
$di->set(Response::class, fn () => new Response(), false);
$di->set(StaticFileServer::class, fn () => new StaticFileServer());

$di->set(RouteCollection::class, function ($c) {
    /** @var \Spider\Path\PathProvider $paths */
    $paths = $c->get(PathProvider::class);
    $public = $paths->getBasePath('public');

    $routes = new RouteCollection();

    $routes->add(new Route(HttpMethod::GET, '/login', HandlerType::SERVER, $public . '/login.php'));
    $routes->add(new Route(HttpMethod::POST, '/login', HandlerType::SERVER, $public . '/login.post.php'));
    $routes->add(new Route(HttpMethod::GET, '/api', HandlerType::SERVER, $public . '/api.php'));

    $routes->add(Route::controller(HttpMethod::GET, '/search', SearchController::class, 'index'));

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

// Pipeline order is significant. Logging wraps everything. Security headers
// sit above error handling so they still apply when a handler throws and
// ErrorMiddleware returns a response directly — a middleware's header-setting
// code after next() never runs on a request that unwinds through an
// exception, only on one that returns normally to it. The layout wrapper
// runs last so it can decorate the final HTML body.
$middlewares = [
    new RequestLogMiddleware($di->get(LoggerInterface::class), 800),
    $di->get(SecurityHeadersMiddleware::class),
    new ErrorMiddleware($di->get('__error_tpl'), $di->get(LoggerInterface::class)),
    new CsrfMiddleware(['/api/public*']),
    new StaticMiddleware($di->get(StaticFileServer::class), $di->get(PathProvider::class)),
    new RoutingMiddleware($di->get(Router::class), $di->get(Dispatcher::class)),
    new FrameMiddleware($di->get(PathProvider::class), true, HttpMethod::GET, ['/api', '/login']),
];

$kernel = fn ($req, $res) => $res;
$runner = array_reduce(
    array_reverse($middlewares),
    fn ($next, $mw) => fn ($req, $res) => $mw->handle($req, $res, $next),
    $kernel
);

$request  = $di->get(Request::class);
$response = $di->get(Response::class);
$final    = $runner($request, $response);
$final->send();
