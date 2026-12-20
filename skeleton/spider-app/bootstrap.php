<?php

declare(strict_types=1);

use App\Controllers\HomeController;
use App\Controllers\LoginController;
use App\Controllers\SearchController;
use Composer\Autoload\ClassLoader;
use Psr\Clock\ClockInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\EventDispatcher\ListenerProviderInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;
use Psr\SimpleCache\CacheInterface;
use Spider\Cache\FileCache;
use Spider\Clock\SystemClock;
use Spider\Compliance\Consent\ConsentLoggerInterface;
use Spider\Compliance\Consent\DatabaseConsentLogger;
use Spider\Compliance\Erasure\ErasureRegistry;
use Spider\Compliance\Erasure\ErasureRegistryInterface;
use Spider\Config\ConfigCache;
use Spider\Config\ConfigInterface;
use Spider\Config\EnvLoader;
use Spider\Config\FileConfig;
use Spider\Config\Parser\IniParser;
use Spider\Config\Parser\JsonParser;
use Spider\Config\RuntimeEnvironment;
use Spider\Console\Command\MakeMigrationCommand;
use Spider\Container\AutowiringCache;
use Spider\Container\Container;
use Spider\Database\DatabaseInterface;
use Spider\Database\Migration\FrameworkMigrations;
use Spider\Database\Migration\MigrationRegistry;
use Spider\Database\Migration\MigrationRunner;
use Spider\Database\Migration\MySqlMigrationLock;
use Spider\Database\MySQL\Connection as MySqlConnection;
use Spider\Database\MySQL\ConnectionOptions as MySqlConnectionOptions;
use Spider\Database\Seeding\SeederRegistry;
use Spider\Database\Seeding\SeederRunner;
use Spider\Event\EventDispatcher;
use Spider\Event\ListenerProvider;
use Spider\Filesystem\FilesystemInterface;
use Spider\Filesystem\Http\StreamHttpClient;
use Spider\Filesystem\LocalFilesystem;
use Spider\Filesystem\S3\S3Filesystem;
use Spider\Filesystem\S3\SigV4Signer;
use Spider\Http\Health\HealthController;
use Spider\Http\HttpMethod;
use Spider\Http\Middleware\SecurityHeadersMiddleware;
use Spider\Http\RateLimit\DatabaseRateLimiter;
use Spider\Http\RateLimit\RateLimiterInterface;
use Spider\Http\Session\NativeSession;
use Spider\Http\Session\SessionInterface;
use Spider\Http\StaticFileServer;
use Spider\I18n\FileMessageLoader;
use Spider\I18n\Locale;
use Spider\I18n\PluralRules;
use Spider\I18n\Translator;
use Spider\I18n\TranslatorInterface;
use Spider\Log\FileLogger;
use Spider\Mail\LogMailer;
use Spider\Mail\MailerInterface;
use Spider\Mail\Smtp\SmtpEncryption;
use Spider\Mail\Smtp\SmtpMailer;
use Spider\Mail\Smtp\StreamSmtpConnection;
use Spider\Observability\Alerting\AlertNotifierInterface;
use Spider\Observability\Alerting\NullAlertNotifier;
use Spider\Observability\Alerting\WebhookAlertNotifier;
use Spider\Observability\ErrorReporting\ErrorReporterInterface;
use Spider\Observability\ErrorReporting\LogErrorReporter;
use Spider\Observability\Tracing\LogSpanExporter;
use Spider\Observability\Tracing\OtlpHttpSpanExporter;
use Spider\Observability\Tracing\Tracer;
use Spider\Path\PathProvider;
use Spider\Plugin\ComposerPluginDiscovery;
use Spider\Plugin\PluginManager;
use Spider\Queue\DatabaseQueue;
use Spider\Queue\QueueInterface;
use Spider\Routing\Dispatcher;
use Spider\Routing\DispatcherInterface;
use Spider\Routing\Route;
use Spider\Routing\RouteCache;
use Spider\Routing\RouteCollection;
use Spider\Routing\Router;
use Spider\Routing\RouterInterface;
use Spider\Security\Audit\AuditLoggerInterface;
use Spider\Security\Audit\Psr3AuditLogger;
use Spider\Security\Auth\Throttle\DatabaseThrottleStore;
use Spider\Security\Auth\Throttle\Throttler;
use Spider\Security\Auth\Throttle\ThrottleStoreInterface;
use Spider\Security\Authorization\Gate;
use Spider\Security\Crypto\Crypto;
use Spider\Security\Crypto\CryptoInterface;
use Spider\Security\Crypto\KeyRing;
use Spider\Security\Crypto\KeyRingFactory;
use Spider\Security\Csp\Nonce;
use Spider\Security\Csrf\CsrfTokenManager;
use Spider\Security\Password\Argon2PasswordHasher;
use Spider\Security\Password\PasswordHasherInterface;
use Spider\Security\Token\DatabaseTokenRepository;
use Spider\Security\Token\TokenRepositoryInterface;
use Spider\Security\Token\TokenService;
use Spider\Security\Token\TokenServiceInterface;

/**
 * Builds and returns the container that Public/index.php (the HTTP front
 * controller) and bin/spider (the console) share, so route, config, database
 * and logger wiring is defined once. HTTP-only concerns, such as the
 * middleware pipelines, stay in Public/index.php.
 *
 * Entry points require Composer's autoloader first and then this file:
 *
 *     require __DIR__ . '/vendor/autoload.php';
 *     $di = require __DIR__ . '/bootstrap.php';
 *
 * Route, config and container caches are read here when present; nothing
 * here writes a cache entry. The route:cache, config:cache and
 * container:cache console commands warm them.
 *
 * Installed plugins (Composer packages of type spider-plugin) register
 * their services before the application's bindings and boot after them.
 *
 * All paths are relative to this application directory, never to the
 * framework package.
 */
return (static function (): Container {
    EnvLoader::load(__DIR__ . '/.env');

    // The boot check shared by Public/index.php and bin/spider: a missing
    // or invalid APP_ENV, APP_DEBUG or LOG_LEVEL stops here with an
    // InvalidConfigurationException, before any service is built.
    $runtime = RuntimeEnvironment::fromProcessEnvironment();
    $appEnv = $runtime->name();
    $logLevel = $runtime->logLevel();

    // APP_KEY (and any APP_PREVIOUS_KEYS still needed after a rotation) is
    // checked here too, so a missing or short key stops both entry points.
    $keyRing = KeyRingFactory::fromEnvironmentValues(
        (string)EnvLoader::get('APP_KEY', ''),
        (string)EnvLoader::get('APP_PREVIOUS_KEYS', ''),
    );

    // The autowiring cache has to be consulted before the container itself
    // exists (its recipes are constructor arguments, not a lazy service), so
    // clock/paths/cache-backend are built directly here rather than resolved
    // from it.
    $clock = new SystemClock();
    $paths = new PathProvider();
    $paths->setBasePath('public', __DIR__ . '/Public');
    $paths->setBasePath('private', __DIR__ . '/Private');
    $paths->setBasePath('configs', __DIR__ . '/Private/Configs');
    $paths->setBasePath('lang', __DIR__ . '/Private/Lang');
    $cache = new FileCache($paths->getBasePath('private') . '/Cache', $clock);
    $autowiringCache = new AutowiringCache($cache);

    $di = new Container($autowiringCache->has() ? $autowiringCache->load() : []);

    // Plugins are the installed Composer packages of type spider-plugin, in
    // package-name order. Discovery reads vendor/composer/installed.php of
    // the autoloader that loaded this application and writes nothing. Every
    // plugin registers before the application binds its own services below,
    // so an application binding for the same id replaces a plugin's; plugins
    // boot at the very end, once the container is complete.
    $vendorDir = dirname((string)(new \ReflectionClass(ClassLoader::class))->getFileName(), 2);
    $plugins = new PluginManager(ComposerPluginDiscovery::fromVendorDir($vendorDir)->discover());
    $plugins->register($di);
    $di->set(PluginManager::class, fn () => $plugins);

    $di->set(RuntimeEnvironment::class, fn () => $runtime);
    $di->set(KeyRing::class, fn () => $keyRing);
    $di->set(ClockInterface::class, fn () => $clock);
    $di->set(PathProvider::class, fn () => $paths);
    $di->set(CacheInterface::class, fn () => $cache);
    $di->set(AutowiringCache::class, fn () => $autowiringCache);

    // Always parses the config files fresh — the source config:cache snapshots.
    $di->set(FileConfig::class, function ($c) {
        /** @var \Spider\Path\PathProvider $paths */
        $paths = $c->get(PathProvider::class);
        $dir = $paths->getBasePath('configs');
        return new FileConfig([$dir . '/config.ini', $dir . '/conf.json'], [new IniParser(), new JsonParser()]);
    });

    // The config the application actually reads: the cached snapshot when
    // config:cache has been run, otherwise the freshly parsed FileConfig.
    $di->set(ConfigInterface::class, function ($c) {
        /** @var \Psr\SimpleCache\CacheInterface $cache */
        $cache = $c->get(CacheInterface::class);
        $configCache = new ConfigCache($cache);
        if ($configCache->has()) {
            return $configCache->load();
        }

        return $c->get(FileConfig::class);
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
        /** @var \Spider\Config\ConfigInterface $conf */
        $conf = $c->get(ConfigInterface::class);
        /** @var \Psr\Log\LoggerInterface $logger */
        $logger = $c->get(LoggerInterface::class);

        $cfg = $conf->get('mysql');

        $socket = trim((string)EnvLoader::get('DB_SOCKET', ''));
        $sslCa = trim((string)EnvLoader::get('DB_SSL_CA', ''));
        $sslVerify = trim((string)EnvLoader::get('DB_SSL_VERIFY', ''));
        $persistent = trim((string)EnvLoader::get('DB_PERSISTENT', ''));

        // The password never has a config-file fallback: it comes from the
        // environment only, so it can never re-enter a versioned config file.
        return new MySqlConnection(
            EnvLoader::get('DB_HOST', $cfg['host'] ?? '127.0.0.1'),
            EnvLoader::get('DB_NAME', $cfg['name'] ?? 'spider'),
            EnvLoader::get('DB_USER', $cfg['user'] ?? 'root'),
            EnvLoader::get('DB_PASS', ''),
            (int)EnvLoader::get('DB_PORT', $cfg['port'] ?? 3306),
            $logger,
            new MySqlConnectionOptions(
                unixSocket: $socket !== '' ? $socket : null,
                sslCa: $sslCa !== '' ? $sslCa : null,
                sslVerifyServerCert: $sslVerify === '' || RuntimeEnvironment::parseBoolean('DB_SSL_VERIFY', $sslVerify),
                persistent: $persistent !== '' && RuntimeEnvironment::parseBoolean('DB_PERSISTENT', $persistent),
            ),
        );
    });

    $di->set(MigrationRegistry::class, function () use ($paths): MigrationRegistry {
        $registry = new MigrationRegistry();
        foreach (FrameworkMigrations::paths() as $path) {
            $registry->addPath($path);
        }
        $registry->addPath($paths->getBasePath('private') . '/' . MakeMigrationCommand::DIRECTORY);

        return $registry;
    });
    $di->set(MigrationRunner::class, fn ($c) => new MigrationRunner(
        $c->get(DatabaseInterface::class),
        $c->get(MigrationRegistry::class),
        new MySqlMigrationLock($c->get(DatabaseInterface::class)),
    ));
    $di->set(SeederRegistry::class, function () use ($paths): SeederRegistry {
        $registry = new SeederRegistry();
        $registry->addPath($paths->getBasePath('private') . '/App/Database/Seeders');

        return $registry;
    });
    $di->set(SeederRunner::class, fn ($c) => new SeederRunner(
        $c->get(DatabaseInterface::class),
        $c->get(SeederRegistry::class),
    ));

    $di->set(StaticFileServer::class, fn ($c) => new StaticFileServer($c->get(ClockInterface::class)));

    $di->set(RateLimiterInterface::class, fn ($c) => new DatabaseRateLimiter($c->get(DatabaseInterface::class), $c->get(ClockInterface::class)));

    // The DB-backed driver by default, same as RateLimiterInterface above.
    // The Redis drivers (Spider\Queue\RedisQueue and the other Redis
    // adapters) are experimental and outside the framework's SemVer promise.
    $di->set(QueueInterface::class, fn ($c) => new DatabaseQueue($c->get(DatabaseInterface::class), $c->get(ClockInterface::class)));

    $di->set(Locale::class, fn () => new Locale(
        EnvLoader::get('APP_LOCALE', 'en'),
        EnvLoader::get('APP_FALLBACK_LOCALE', 'en'),
        EnvLoader::get('APP_TIMEZONE', 'UTC')
    ));

    $di->set(TranslatorInterface::class, function ($c) {
        /** @var \Spider\Path\PathProvider $paths */
        $paths = $c->get(PathProvider::class);
        /** @var \Spider\I18n\Locale $locale */
        $locale = $c->get(Locale::class);
        return new Translator(new FileMessageLoader($paths->getBasePath('lang')), new PluralRules(), $locale);
    });

    // MAIL_HOST unset in dev: mail is logged instead of sent, same
    // "off unless configured" default as Tracer's OTEL_EXPORTER_OTLP_ENDPOINT above.
    $di->set(MailerInterface::class, function ($c) {
        /** @var \Psr\Log\LoggerInterface $logger */
        $logger = $c->get(LoggerInterface::class);
        $mailHost = EnvLoader::get('MAIL_HOST', '');

        if ($mailHost === '') {
            return new LogMailer($logger);
        }

        // STARTTLS unless MAIL_ENCRYPTION says otherwise; an unknown value
        // throws instead of silently sending in plaintext.
        $encryption = SmtpEncryption::fromString((string)EnvLoader::get('MAIL_ENCRYPTION', ''));

        $username = EnvLoader::get('MAIL_USERNAME', '');
        $password = EnvLoader::get('MAIL_PASSWORD', '');

        return new SmtpMailer(
            new StreamSmtpConnection(),
            $mailHost,
            (int)EnvLoader::get('MAIL_PORT', 587),
            $encryption,
            EnvLoader::get('MAIL_HELO_DOMAIN', 'localhost'),
            $username !== '' ? $username : null,
            $password !== '' ? $password : null
        );
    });

    // S3_BUCKET unset in dev: uploads go to local disk under Private/Storage
    // instead of a real S3-compatible endpoint, same "off unless configured" default as Mailer above.
    $di->set(FilesystemInterface::class, function ($c) {
        /** @var \Spider\Path\PathProvider $paths */
        $paths = $c->get(PathProvider::class);
        $s3Bucket = EnvLoader::get('S3_BUCKET', '');

        if ($s3Bucket === '') {
            return new LocalFilesystem($paths->getBasePath('private') . '/Storage', EnvLoader::get('STORAGE_BASE_URL', ''));
        }

        $signer = new SigV4Signer(
            EnvLoader::get('S3_ACCESS_KEY_ID', ''),
            EnvLoader::get('S3_SECRET_ACCESS_KEY', ''),
            EnvLoader::get('S3_REGION', 'us-east-1')
        );

        /** @var \Psr\Clock\ClockInterface $clock */
        $clock = $c->get(ClockInterface::class);

        return new S3Filesystem(
            new StreamHttpClient(),
            $signer,
            $clock,
            EnvLoader::get('S3_ENDPOINT', ''),
            $s3Bucket,
            EnvLoader::get('S3_PUBLIC_BASE_URL', '')
        );
    });

    // Logs at CRITICAL by default — a real error-tracking service (Sentry and
    // similar) is a drop-in replacement behind the same interface.
    $di->set(ErrorReporterInterface::class, fn ($c) => new LogErrorReporter($c->get(LoggerInterface::class)));

    // Security events go to their own file, <env>.audit-YYYY-MM-DD.log, at
    // INFO and above whatever LOG_LEVEL says, so a production threshold of
    // WARNING never drops them. Retention and access control of that file
    // are the operator's responsibility.
    $di->set(AuditLoggerInterface::class, function ($c) use ($appEnv) {
        /** @var \Spider\Path\PathProvider $paths */
        $paths = $c->get(PathProvider::class);
        /** @var \Psr\Clock\ClockInterface $clock */
        $clock = $c->get(ClockInterface::class);

        return new Psr3AuditLogger(
            new FileLogger($paths->getBasePath('private') . '/Logs', "{$appEnv}.audit", LogLevel::INFO, $clock),
            $clock,
        );
    });

    // ALERT_WEBHOOK_URL unset in dev: alerts (token-reuse detection, throttle
    // lockouts, ...) are discarded, the same "off unless configured" default
    // as Mailer/Tracer above.
    $di->set(AlertNotifierInterface::class, function () {
        $webhookUrl = EnvLoader::get('ALERT_WEBHOOK_URL', '');

        return $webhookUrl === '' ? new NullAlertNotifier() : new WebhookAlertNotifier($webhookUrl);
    });

    // Security services. Guards are request-scoped and stay unbound.
    $di->set(CryptoInterface::class, fn ($c) => new Crypto($c->get(KeyRing::class)));
    // The pepper is separate from APP_KEY and must never change: rotating it
    // would invalidate every stored password hash. It is read only when
    // passwords are hashed, so apps without passwords need not set it.
    $di->set(PasswordHasherInterface::class, fn () => new Argon2PasswordHasher(
        KeyRingFactory::decodeKey('APP_PEPPER', (string)EnvLoader::get('APP_PEPPER', '')),
    ));
    $di->set(TokenRepositoryInterface::class, fn ($c) => new DatabaseTokenRepository($c->get(DatabaseInterface::class), $c->get(ClockInterface::class)));
    $di->set(TokenServiceInterface::class, fn ($c) => new TokenService(
        $c->get(TokenRepositoryInterface::class),
        $c->get(CryptoInterface::class),
        $c->get(ClockInterface::class),
        $c->get(AlertNotifierInterface::class),
        $c->get(AuditLoggerInterface::class),
    ));
    $di->set(ThrottleStoreInterface::class, fn ($c) => new DatabaseThrottleStore($c->get(DatabaseInterface::class)));
    $di->set(Throttler::class, fn ($c) => new Throttler(
        $c->get(ThrottleStoreInterface::class),
        $c->get(ClockInterface::class),
        alerts: $c->get(AlertNotifierInterface::class),
    ));
    $di->set(Gate::class, fn ($c) => new Gate($c->get(AuditLoggerInterface::class)));

    $di->set(ConsentLoggerInterface::class, fn ($c) => new DatabaseConsentLogger($c->get(DatabaseInterface::class), $c->get(ClockInterface::class)));

    // A single shared instance: erasure handlers register() against it at
    // boot, so it must be the same object every consumer resolves.
    $di->set(ErasureRegistryInterface::class, fn () => new ErasureRegistry());

    // OTEL_EXPORTER_OTLP_ENDPOINT is the standard OpenTelemetry env var name,
    // honored here without depending on the OpenTelemetry SDK itself (see
    // Spider\Observability\Tracing\OtlpHttpSpanExporter). Tracing is
    // experimental: Public/index.php traces requests only when the endpoint
    // is set. A Tracer resolved without it writes spans to the application log.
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

    // The live route table: the application's routes, and those plugins add
    // in boot(). route:cache and container:cache snapshot it after boot.
    $di->set(RouteCollection::class, function () {
        $routes = new RouteCollection();

        $routes->add(Route::controller(HttpMethod::GET, '/', HomeController::class, 'index'));
        $routes->add(Route::controller(HttpMethod::GET, '/login', LoginController::class, 'show'));
        $routes->add(Route::controller(HttpMethod::POST, '/login', LoginController::class, 'submit'));
        $routes->add(Route::controller(HttpMethod::GET, '/search', SearchController::class, 'index'));

        // Own pipeline (see index.php's $apiMiddlewares): no session, CSRF,
        // or CSP — token-authenticated and stateless (docs/security-and-api-spec.md §I.2).
        $routes->group('/api/v1', function (RouteCollection $api) {
            $api->add(Route::controller(HttpMethod::GET, '/health', HealthController::class, 'health'));
            $api->add(Route::controller(HttpMethod::GET, '/ready', HealthController::class, 'ready'));
            $api->add(Route::controller(HttpMethod::GET, '/search', SearchController::class, 'api'));
        });

        return $routes;
    });

    // The router matches against the route:cache snapshot when there is one,
    // otherwise against the live table.
    $di->set(Router::class, function ($c) {
        /** @var \Psr\SimpleCache\CacheInterface $cache */
        $cache = $c->get(CacheInterface::class);
        $routeCache = new RouteCache($cache, $c);

        return new Router($routeCache->has() ? $routeCache->load() : $c->get(RouteCollection::class));
    });
    $di->set(RouterInterface::class, fn ($c) => $c->get(Router::class));

    // Shared per-request instance: the header emitted by SecurityHeadersMiddleware
    // and the value templates render must be the identical nonce.
    $di->set(Nonce::class, fn () => new Nonce());

    // The only owner of PHP's native session. Its Secure cookie flag follows
    // the request scheme resolved through TRUSTED_PROXIES once the front
    // controller has bound the request; the console has no request and
    // falls back to the HTTPS server parameter.
    $di->set(SessionInterface::class, fn ($c) => new NativeSession(
        secure: $c->has(ServerRequestInterface::class)
            ? $c->get(ServerRequestInterface::class)->getUri()->getScheme() === 'https'
            : null,
    ));
    $di->set(CsrfTokenManager::class, fn ($c) => new CsrfTokenManager($c->get(SessionInterface::class)));

    $di->set(Dispatcher::class, fn ($c) => new Dispatcher(
        $c->get(PathProvider::class)->getBasePath('private') . '/App/Views',
        fn (string $class) => $c->get($class),
        $c->get(Nonce::class),
        $c->get(CsrfTokenManager::class),
    ));
    $di->set(DispatcherInterface::class, fn ($c) => $c->get(Dispatcher::class));

    $di->set(SecurityHeadersMiddleware::class, fn ($c) => new SecurityHeadersMiddleware(
        $c->get(Nonce::class),
        true,
        "default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; font-src 'self'; script-src 'self' 'unsafe-inline'; base-uri 'self'; frame-ancestors 'self'"
    ));

    // Error pages live outside the web root, so they can never be requested directly.
    $di->set('__error_tpl', function ($c) {
        /** @var \Spider\Path\PathProvider $paths */
        $paths = $c->get(PathProvider::class);
        $errors = $paths->getBasePath('private') . '/App/Views/errors';

        return [
            404 => $errors . '/404.php',
            500 => $errors . '/500.php',
        ];
    });

    // PSR-14 events. Plugins and application code add listeners to
    // ListenerProvider and dispatch through EventDispatcherInterface.
    $di->set(ListenerProvider::class, fn () => new ListenerProvider());
    $di->set(ListenerProviderInterface::class, fn ($c) => $c->get(ListenerProvider::class));
    $di->set(EventDispatcherInterface::class, fn ($c) => new EventDispatcher($c->get(ListenerProviderInterface::class)));

    $plugins->boot($di);

    return $di;
})();
