<?php

require_once __DIR__ . '/Spider/Autoload/AutoloaderInterface.php';
require_once __DIR__ . '/Spider/Autoload/Autoloader.php';

use Spider\Autoload\Autoloader;

$loader = new Autoloader();
$loader->addNamespace('Spider\\', __DIR__ . '/Spider');
$loader->addNamespace('App\\', __DIR__ . '/Private/App');
$loader->addNamespace('', __DIR__ . '/Private/Plugins');
$loader->register();

use Spider\Container\Container;
use Spider\Path\PathProvider;
use Spider\Config\EnvLoader;
use Spider\Config\FileConfig;
use Spider\Config\Parser\IniParser;
use Spider\Config\Parser\JsonParser;
use Spider\Http\Request;
use Spider\Http\Response;
use Spider\Http\HttpMethod;
use Spider\Http\StaticFileServer;

use Spider\Database\DatabaseInterface;
use Spider\Database\MySQL\Connection as MySqlConnection;
use Spider\Database\DB;

use Spider\Http\Middleware\CsrfMiddleware;
use Spider\Http\Middleware\SecurityHeadersMiddleware;
use Spider\Http\Middleware\StaticMiddleware;
use Spider\Http\Middleware\RoutingMiddleware;
use Spider\Http\Middleware\FrameMiddleware;
use Spider\Http\Middleware\ErrorMiddleware;
use Spider\Http\Middleware\RequestLogMiddleware;

use Spider\Routing\RouteCollection;
use Spider\Routing\Router;
use Spider\Routing\Route;
use Spider\Routing\HandlerType;
use Spider\Routing\Dispatcher;

use Spider\Log\FileLogger;
use Spider\Log\LoggerInterface;
use Spider\Log\LogLevel;

use App\Controllers\SearchController;

EnvLoader::load(__DIR__ . '/.env');

// APP_ENV drives the log channel/threshold split: dev keeps full detail
// (including SQL text), prod stays at WARNING+ so query parameters are never
// written to disk.
$appEnv = EnvLoader::get('APP_ENV', 'dev');
$logLevel = EnvLoader::get('LOG_LEVEL', $appEnv === 'prod' ? LogLevel::WARNING : LogLevel::DEBUG);

$di = new Container();

// Resolve the DB connection lazily through the container so the static facade
// and container-managed services share a single connection instance.
DB::setResolver(function () use ($di) {
    return $di->get(DatabaseInterface::class);
});

$di->set(PathProvider::class, function () {
    $p = new PathProvider();
    $p->setBasePath('public', __DIR__ . '/Public');
    $p->setBasePath('private', __DIR__ . '/Private');
    $p->setBasePath('configs', __DIR__ . '/Private/Configs');
    $p->setBasePath('plugins', __DIR__ . '/Private/Plugins');
    return $p;
});

$di->set(FileConfig::class, function ($c) {
    /** @var PathProvider $paths */
    $paths = $c->get(PathProvider::class);
    $dir = $paths->getBasePath('configs');
    return new FileConfig([$dir . '/config.ini', $dir . '/conf.json'], [new IniParser(), new JsonParser()]);
});

$di->set(LoggerInterface::class, function ($c) use ($appEnv, $logLevel) {
    /** @var PathProvider $paths */
    $paths = $c->get(PathProvider::class);
    $logDir = $paths->getBasePath('private') . '/Logs';
    return new FileLogger($logDir, "{$appEnv}.spider", $logLevel);
});

$di->set(DatabaseInterface::class, function ($c) {
    /** @var FileConfig $conf */
    $conf = $c->get(FileConfig::class);
    /** @var LoggerInterface $logger */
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

$di->set(Request::class, fn() => new Request(), false);
$di->set(Response::class, fn() => new Response(), false);
$di->set(StaticFileServer::class, fn() => new StaticFileServer());

$di->set(RouteCollection::class, function ($c) {
    /** @var PathProvider $paths */
    $paths = $c->get(PathProvider::class);
    $public = $paths->getBasePath('public');

    $routes = new RouteCollection();

    $routes->add(new Route(HttpMethod::GET,  '/login', HandlerType::SERVER, $public . '/login.php'));
    $routes->add(new Route(HttpMethod::POST, '/login', HandlerType::SERVER, $public . '/login.post.php'));
    $routes->add(new Route(HttpMethod::GET,  '/api',   HandlerType::SERVER, $public . '/api.php'));

    $routes->add(Route::controller(HttpMethod::GET, '/search', SearchController::class, 'index'));

    return $routes;
});

$di->set(Router::class, fn($c) => new Router($c->get(RouteCollection::class)));
$di->set(Dispatcher::class, fn() => new Dispatcher());

$di->set('__error_tpl', function ($c) {
    /** @var PathProvider $paths */
    $paths = $c->get(PathProvider::class);
    return [
        '404' => $paths->getBasePath('public') . '/errors/404.php',
    ];
});

// Pipeline order is significant: logging wraps everything, error handling must
// sit above the handlers it catches, and the layout wrapper runs last so it can
// decorate the final HTML body.
$middlewares = [
    new RequestLogMiddleware($di->get(LoggerInterface::class), 800),
    new ErrorMiddleware(($di->get('__error_tpl')['500'] ?? null) ?: null, $di->get(LoggerInterface::class)),
    new SecurityHeadersMiddleware(
        true,
        "default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; script-src 'self' 'unsafe-inline'; base-uri 'self'; frame-ancestors 'self'"
    ),
    new CsrfMiddleware(['/api/public*']),
    new StaticMiddleware($di->get(StaticFileServer::class), $di->get(PathProvider::class)),
    new RoutingMiddleware($di->get(Router::class), $di->get(Dispatcher::class), $di->get('__error_tpl')),
    new FrameMiddleware($di->get(PathProvider::class), true, HttpMethod::GET, ['/api', '/login']),
];

$kernel = fn($req, $res) => $res;
$runner = array_reduce(
    array_reverse($middlewares),
    fn($next, $mw) => fn($req, $res) => $mw->handle($req, $res, $next),
    $kernel
);

$request  = $di->get(Request::class);
$response = $di->get(Response::class);
$final    = $runner($request, $response);
$final->send();
