# Changelog

All notable changes to Spider are documented here.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Changed
- **Breaking:** `HttpMethod` and `HandlerType` are string-backed enums instead
  of integer flags. Route factories take a method case or a list of cases;
  `Route` is immutable, `middleware()` becomes `withMiddleware()`, and
  `Router::match()` returns a `RouteMatch` with the parameters for that
  request. `Dispatcher` now handles all route types, including PHP files
  with `$request` and `$params` available. `FrameMiddleware` takes a list of
  methods. Route-cache v2 snapshots are ignored; run `route:clear` and
  `route:cache` after upgrading.
- **Breaking:** `TokenServiceInterface::rotate()` returns a `TokenPair`, a
  new access token and a new refresh token in the presented token's family
  with its scopes, instead of a single `IssuedToken`. It takes
  `$accessTtl` (default 900 seconds) and `$refreshTtl` (default 1209600
  seconds, 14 days) in place of `$ttl`, which set the refresh-token
  lifetime and defaulted to an hour. Callers read `->access` and
  `->refresh`; custom implementations of the interface must change the
  signature and add `issuePair()`.
- **Breaking:** `CronExpression::parse()` accepts only standard five-field
  cron syntax and throws `InvalidArgumentException` naming the field for
  anything else; `ScheduledCommand::cron()` checks the expression, so a bad
  schedule entry fails where it is defined instead of running at the wrong
  time. Rejected input includes words and numbers
  with other characters (`abc`, `5x`, `1.5`), negative numbers, empty list
  items (`1,,2`), a range or step with a missing or extra part (`/5`,
  `1-2-3`, `1-5/2/3`), a step of 0 or above the field's maximum (`*/60` in
  the minute field), reversed ranges, and `?`, `L`, `#` and macros such as
  `@daily`. Words used to be read as 0 and other input as its leading digits,
  so `abc * * * *` ran at minute 0 of every hour.
- **Breaking:** when both the day-of-month and the day-of-week field are
  restricted (neither contains `*`), a cron expression matches a day that
  matches either field, as cron does: `0 0 1 * MON` runs on the 1st of every
  month and on every Monday. Both fields used to have to match. A single
  value with a step runs to the end of the field: `5/15` in the minute field
  means minutes 5, 20, 35 and 50 instead of only 5.
- **Breaking:** `Query::table()` starts a new statement: it returns a new
  `Query` on the same connection with only the table set and leaves the
  query it is called on unchanged, so conditions, joins and limits no longer
  carry over from one `table()` call to the next. A `Query` without a table,
  such as one the container autowires and shares, is an entry point: its
  clause and terminal methods throw `LogicException`. Code that called
  `$query->table('users')` and kept using `$query` must use the returned
  query instead. The properties of `Query` are private.
- **Breaking:** `Query::where()` compiles a null value to `IS NULL` in the
  two-argument form and with `=`, and to `IS NOT NULL` with `!=`. Any other
  operator with null throws `InvalidArgumentException`. All of them used to
  compile to a comparison with a bound null, which matches no row.
- **Breaking:** `PolicyInterface::allows()` and `Gate::allows()`,
  `denies()` and `authorize()` take `?Identity`, where null is a guest.
  Every application policy must change its signature to `?Identity $who`.
  The Gate passes guests to the registered policy, so a policy can allow
  public reads; unregistered resources stay denied, and `OwnerPolicy` and
  `RolePolicy` deny guests for every action. A denied guest is audited
  with no actor.
- **Breaking:** `FilesystemInterface::write()` takes an optional third
  argument, `WriteOptions`, with a content type and a Cache-Control value.
  Every implementation must add the parameter. `LocalFilesystem` accepts
  it and stores only the bytes; `S3Filesystem` sends both with the upload.
- The skeleton loads plugins at boot: every plugin registers before the
  application binds its own services, so an application binding replaces a
  plugin binding for the same id, and every plugin boots after them. The
  skeleton binds `PluginManager`, `ListenerProvider`,
  `ListenerProviderInterface` and `EventDispatcherInterface`.
  `RouteCollection::class` is always the live route table, application and
  plugin routes together; `Router` reads the `route:cache` snapshot when one
  exists. `route:cache` and `container:cache` snapshot the live table after
  the plugins have booted, so plugin routes are cached too. The
  `__fresh_routes` container id is removed.
- **Breaking:** `SmtpMailer` uses STARTTLS unless another `SmtpEncryption` is
  passed; it used to send in plaintext. The skeleton reads `MAIL_ENCRYPTION`
  through the new `SmtpEncryption::fromString()`: `starttls` or empty (the
  default), `tls` or `ssl` (implicit TLS, port 465) and `none`, in any case.
  Any other value throws `InvalidArgumentException` when the mailer is built
  instead of silently sending in plaintext. `tls` means implicit TLS, not
  STARTTLS on port 587.
- **Breaking:** MySQL connections are no longer persistent. Set
  `DB_PERSISTENT=true` (`ConnectionOptions(persistent: true)`) to keep them
  open between requests; such a connection carries user variables,
  temporary tables and named locks into the next request.
- An invalid route path pattern throws `InvalidArgumentException` when the
  route is created or its group prefix is applied, naming the path and the
  reason: an unterminated or empty placeholder, a parameter name used twice,
  or a constraint PCRE cannot compile. Such a route used to never match, and
  an invalid constraint emitted a PHP warning on every request. A cached
  route table holding such a pattern fails to load with the "Run
  route:clear" message.
- The Redis and S3 adapters, tracing and metrics, MFA and passkeys, and the
  compliance helpers are experimental: their classes carry `@experimental`,
  are outside the SemVer promise and may change in a 1.x minor release. The
  API reference marks their pages, and the new stability page
  (`docs/architecture/stability.md`) lists them and how each is switched on.
- The skeleton's front controller adds `TracingMiddleware` to its pipelines
  only when `OTEL_EXPORTER_OTLP_ENDPOINT` is set. Without it no request is
  traced and the application log no longer gets a span line per request.
- `Router::getAllowedMethods()` returns the methods sorted and adds `OPTIONS`
  for every routed path and `HEAD` where `GET` is allowed, so the `Allow`
  header of a 405 response lists them.
- `PasswordHasherInterface` adds `dummyHash()`. `Throttler` takes a
  `decaySeconds` option (default 3600) and adds `reserve()` and
  `withFreeAttempts()`; `SessionGuard` takes `accountFreeAttempts` (50) and
  `ipFreeAttempts` (20).
- **Breaking:** the PSR-7 message classes follow PSR-7, RFC 3986 and
  RFC 9110 strictly. `Uri` rejects an invalid scheme or host,
  `Uri::getPath()` reduces leading slashes to one (so `//admin` is routed as
  `/admin`), header values lose surrounding spaces and tabs, request methods
  must be tokens, `UploadedFile` rejects unknown error codes and
  `StreamFactory::createStreamFromFile()` rejects unknown modes. See Fixed for
  each change.
- **Breaking:** `Spider\Security\Csrf\TokenManager` is removed. CSRF tokens
  come from the new `CsrfTokenManager`, which stores them through
  `SessionInterface`; `CsrfMiddleware` takes it as its first argument, and
  `View` and `Dispatcher` take it as an optional last argument for
  `$csrf_field()`. `NativeSession` takes the secure flag, SameSite value and
  cookie name, and is now the only code that touches PHP's native session.
  `SessionGuard` takes an optional `CsrfTokenManager`.
- `Psr3AuditLogger` records a missing actor as `null` instead of `system`,
  writes context objects as their class name only, and timestamps entries in
  UTC from the clock. The throttle lockout alert is titled `Login throttle
  lockout` and carries the key type and attempt count instead of the key.
- A missing, malformed or shorter-than-32-byte `APP_KEY` stops boot, and
  `KeyRing` rejects keys under 32 bytes. `Crypto::hmac()` returns
  `v<key version>:<hex>`, and `hmacVerify()` checks against the key version
  the value names; the `tokens.token_hash` column is `VARCHAR(80)`. Tokens and
  recovery codes hashed in the old format no longer verify.
- The application refuses to boot with a missing or invalid `APP_ENV` (exactly
  `dev` or `prod`), `APP_DEBUG` (boolean, never true in prod) or `LOG_LEVEL`,
  checked by the new `Spider\Config\RuntimeEnvironment` before any service is
  built. `APP_DEBUG` now works: it adds the exception to the plain 500 page
  (`ErrorMiddleware`'s new `debug` option) and turns on error display. A
  `.env` saved with a UTF-8 byte order mark is read correctly; one saved as
  UTF-16 is rejected.
- **Breaking:** `Spider\Mvc\View` escapes all view data before the template
  sees it (strings, `Stringable` values and arrays, keys included), so
  templates print variables directly and use `$e()` only for values they
  compute themselves. `$raw()` now takes a variable name and returns its
  original value (`$raw('content')` in layouts). View data may hold only
  scalars, null, arrays, `Stringable`, `DateTimeInterface` and `BackedEnum`;
  other objects, and keys named after the helpers, are rejected. Templates
  no longer see `$this`. The sample templates are migrated.
- `logout()` on a token guard revokes the presented token. `ErrorMiddleware`
  answers a `ValidationException` with 422 instead of 500.
- `SeederRunner::run()` returns the number of seeders it ran. Application
  seeders are discovered from `Private/App/Database/Seeders` in filename order.
- The Redis throttle store keeps attempts and the last attempt time in two keys
  instead of one hash; throttle state written by earlier versions is ignored.
- The framework package no longer contains or autoloads the sample
  application. New applications start from the `yeoblyv/spider-skeleton`
  create-project package, developed in `skeleton/spider-app/`, which holds
  `App\`, `Private/`, `Public/`, `bootstrap.php`, `bin/spider`, `.env.example`,
  the deploy templates and their setup scripts. The application's
  `bootstrap.php` returns the container.
- `TokenRepositoryInterface` gains `revokeIfActive()`, which revokes a token only
  if it is still active. `DatabaseRateLimiter::hit()` rejects a window shorter
  than one second.
- Request paths that start with `//` are kept as written instead of being
  rewritten by URL parsing.
- `Dispatcher` requires an explicit views directory as its first constructor
  argument and no longer falls back to a path inside the framework package.
- The Composer package is now named `yeoblyv/spider`. Replace `spider/framework`
  with `yeoblyv/spider` in `require` sections.
- Require PHP 8.3 or later. CI now covers PHP 8.3, 8.4 and 8.5 on Linux, macOS and Windows.
- Redis adapters now require an explicit `composer require predis/predis:^3.8`
  in applications that use them. Other installations no longer pull in Predis.
- Migration runners no longer wrap migrations in a transaction because MySQL DDL
  commits implicitly. `DatabaseInterface` implementations must provide
  `inTransaction()`. `MigrationRunner::up()` and `down()` return the versions
  affected by the call, and `down()` accepts a step count.

### Added
- `TokenServiceInterface::issuePair()` issues an access token and a refresh
  token in one new family, returned as a `TokenPair`, for logins that hand
  out refresh tokens. `issue()` still issues a standalone token in a family
  of its own.
- `docs/architecture/stability.md` lists the known limitations of the
  experimental Redis, tracing and metrics, MFA and passkey, and compliance
  modules, so adopters can judge whether to use them in 1.0.
- Lifecycle operations for the token, login-throttle and rate-limit
  stores. `TokenServiceInterface::revokeAllFor()` logs a subject out
  everywhere, `listFor()` lists its usable tokens as claims and
  `purge()` deletes expired and revoked tokens before a cutoff.
  `TokenRepositoryInterface` gains `revokeBySubject()`,
  `findBySubject()`, `deleteBySubject()` (for erasure) and
  `deleteExpired()`, and `ThrottleStoreInterface` and
  `RateLimiterInterface` gain `prune()`. Custom implementations of these
  interfaces must add the methods. ADR-0008 records the decision.
- `Query::orWhere()`, `whereNull()`, `whereNotNull()`, `whereIn()`,
  `whereNotIn()`, `whereGroup()` and `orWhereGroup()`. Columns go through
  the identifier allow-list and values are bound. `whereIn()` with an empty
  list matches no row and `whereNotIn()` with an empty list excludes nothing;
  a null in either list throws `InvalidArgumentException`. The skeleton's
  search uses `whereGroup()` instead of raw SQL.
- A plugin system. `Spider\Plugin\PluginInterface` has `register()` and
  `boot()`. `ComposerPluginDiscovery` reads `vendor/composer/installed.php`,
  finds the installed packages of type `spider-plugin` and instantiates the
  entry class each one names in `extra.spider.plugin` of its composer.json,
  in package-name order. `PluginManager` runs `register()` on every plugin
  before any `boot()`. A plugin that cannot be loaded stops boot with a
  `PluginException` that names the package. `skeleton/spider-plugin`
  implements the contract.
- PSR-14 event dispatching: `Spider\Event\EventDispatcher` and
  `Spider\Event\ListenerProvider`, which matches listeners by event class,
  parent class or interface and orders them by priority, then registration
  order. The framework now requires `psr/event-dispatcher` ^1.0 and
  Composer 2.1 or later (`composer-runtime-api` ^2.1).
- `Spider\Database\MySQL\ConnectionOptions`, an optional last argument of
  `MySQL\Connection`, selects TLS with a CA file and server certificate
  verification, a Unix socket, and persistent connections. The skeleton reads
  `DB_SSL_CA`, `DB_SSL_VERIFY` (default true), `DB_SOCKET` and
  `DB_PERSISTENT` (default false).
- HEAD requests are served by GET routes and by `StaticMiddleware` with the GET
  status and headers and an empty body, so monitors and load balancers that
  probe with HEAD get the GET status. A plain OPTIONS request on a routed path
  gets 204 with an `Allow` header. `HttpMethod` gains `HEAD` and `OPTIONS`
  flags for routes that handle those methods themselves (`ANY` keeps its
  value), and `fromName()` and `names()`. `ResponseEmitter::emit()` takes a
  `withBody` flag, which the skeleton's front controller turns off for HEAD.
- `TRUSTED_PROXIES` (comma-separated addresses and CIDR ranges, validated at
  boot by `Spider\Http\TrustedProxies`) and `Spider\Http\ClientIp`: the
  request factory resolves the client address and scheme through trusted
  proxies and stores the address in the `client_ip` request attribute, which
  the API rate limiter now keys on. Pass `ClientIp::of($request)` to
  `SessionGuard` so login throttling is per client behind a load balancer.
- A dedicated audit log: the skeleton writes security events to
  `<env>.audit-YYYY-MM-DD.log` at INFO whatever `LOG_LEVEL` says.
  `SessionGuard` (login success and failure, logout), `TokenService` (issue,
  revoke, rotate, reuse) and `Gate` (denials) emit audit events through an
  optional `AuditLoggerInterface` (`NullAuditLogger` by default).
  `Psr3AuditLogger` takes a clock and a level; `WebhookAlertNotifier` takes an
  optional transport.
- The skeleton builds the key ring from `APP_KEY` and the optional
  `APP_PREVIOUS_KEYS` at boot (`Spider\Security\Crypto\KeyRingFactory`; key
  versions are derived from the key bytes) and provides `KeyRing`,
  `CryptoInterface`, `PasswordHasherInterface` (from a separate `APP_PEPPER`),
  `TokenServiceInterface`, `Throttler` and `Gate` as container services.
  `create-project` generates `APP_PEPPER` along with `APP_KEY`.
  `CryptoInterface::hmacCandidates()` and `KeyRing::versions()` support lookups
  across key versions.
- `TokenGuardInterface` (`claims()` of the presented token),
  `RequireScopeMiddleware` for per-route scope checks (403 with an
  `insufficient_scope` challenge), the `auth.claims` request attribute set by
  `ApiAuthMiddleware`, and typed token errors: `TokenException` with
  `InvalidTokenException` and `ExpiredTokenException`;
  `TokenReuseException` now extends `TokenException`.
- Added `migrate`, `migrate:rollback`, `migrate:status` and `db:seed` console
  commands, with `FrameworkMigrations` registering the five framework migration
  directories. `MakeMigrationCommand::DIRECTORY` defines the application
  migration path shared by `make:migration` and `migrate`.
- `ServerRequestFactory::fromArrays()` builds a request from explicit server
  parameters and request data.
- `Spider\Http\Factory\UploadedFileFactory`, the PSR-17 uploaded file
  factory.
- The contract test suite runs the php-http PSR-7 integration suite against
  the message classes and factories.
- A pluggable migration lock with a MySQL `GET_LOCK()` implementation and a
  `MigrationException` that preserves the failed migration and its original
  error.

### Removed
- The global `buildContainer()` function and the unused `Private/Plugins`
  directory.
- Unused Montserrat font files from the web root (`Public/static/`).

### Fixed
- Cron expressions accept the month names `JAN` to `DEC` and the day names
  `SUN` to `SAT` in any case, and `7` as Sunday. Names used to be read as 0,
  so `0 0 * * MON-FRI` ran only on Sundays, and `7` was rejected.
- For an absolute-form request target such as `GET http://example.com/x`,
  the target's authority is the host, as RFC 9112 requires: a conflicting
  Host field is ignored and the request's Host header comes from the
  target. An authority without a port uses the scheme's default instead of
  the port the server listens on.
- Responses to authenticated API requests carry `Cache-Control: no-store`
  unless the handler set its own Cache-Control, so a shared cache or the
  client never keeps data meant for one caller. Only error responses
  carried it before.
- A `Query` shared through the container no longer carries one statement's
  conditions into the next, so the persistence guide's overview example
  counts every published post, and `where($column, null)` matches the rows
  where the column is NULL.
- S3 uploads send a Content-Type (`application/octet-stream` unless
  `WriteOptions` names one) and always a Content-Length, and both are
  signed. Uploads used to go out as `application/x-www-form-urlencoded`
  with a PHP notice, and an empty file was refused with HTTP 411.
- `UploadedFile::getStream()` and `moveTo()` throw a `RuntimeException` for a
  failed upload and for a file without a temporary path, instead of a
  `ValueError` from `fopen('')`; a stream-backed upload with an error can no
  longer be moved. The constructor rejects an error code that is not an
  `UPLOAD_ERR_*` constant, and a failed move or copy no longer emits a PHP
  warning.
- `Uri` validates the scheme (a letter followed by letters, digits, `+`, `-`
  or `.`) and the host (a reg-name or a bracketed IPv6 address) in the
  constructor, `withScheme()` and `withHost()`, percent-encodes reserved
  characters in the user info (`foo@bar.com` becomes `foo%40bar.com`) without
  encoding twice, and `getPath()` reduces leading slashes to one while the
  string form keeps them.
- Header names and values are validated as RFC 9110 requires: a name with a
  trailing newline, a value with any control character other than HTAB, and
  a value that is not a string are rejected with `InvalidArgumentException`;
  leading and trailing spaces and tabs are trimmed from values.
- `Response::withStatus()` rejects a reason phrase with control characters,
  such as CR or LF.
- A request method must be an RFC 9110 token; `ServerRequestFactory` answers
  a malformed method, header value or upload entry with
  `BadRequestHttpException` (a 400).
- `ServerRequest` sets the `Host` header from its URI on construction, as its
  first header, and `withUri()` moves a replaced `Host` header to the front.
- `ServerRequest::getAttribute()` returns an attribute set to `null` instead
  of the default.
- `ServerRequestFactory` takes the protocol version from `SERVER_PROTOCOL`, so
  an HTTP/1.0 request reports `1.0`.
- `StreamFactory::createStreamFromFile()` throws `RuntimeException` for an
  empty file name and `InvalidArgumentException` for an invalid mode, as
  PSR-17 requires.
- Web requests that render no form no longer start a PHP session.
  `CsrfMiddleware` created the CSRF token on every request, so static
  files, error pages and HEAD requests got a session cookie, a session
  file and the session's no-cache headers next to their own caching
  headers. The token is now created when a form renders it, and a missing
  or empty submitted token is refused without reading the session.
- A placeholder constraint ends at the brace that closes the placeholder,
  so `{year:\d{4}}` works. Constraints may also contain `#`, which broke the
  compiled regex, and groups, which shifted the values of later parameters:
  `/a/{id:(\d+)}/{slug}` gave `slug` the value of `id`.
- Route patterns match literal text literally. `.`, `+`, `(` and other
  regex characters outside a placeholder acted as regex syntax, so
  `/feed.xml` also matched `/feedXxml`.
- S3 requests are signed in UTC whatever the server's default timezone.
  `SigV4Signer` formatted the request date and credential scope in the
  clock's own zone, which S3 rejects.
- `S3Filesystem::exists()` returns false only for a 404 and throws a
  `RuntimeException` for any other error status, such as 403 or 500, instead
  of reporting the object as missing.
- Building a `SessionGuard` no longer computes an Argon2id hash. Unknown logins
  are verified against the new `PasswordHasherInterface::dummyHash()`, which
  costs as much to verify as a real hash but needs no hashing to create.
- `/api/v1/ready` is exempt from the database-backed rate limiter, so it
  answers its documented 503 instead of a 500 when the database is down.
- Forward the Authorization header through the Apache rewrite rules and
  virtual-host template when using PHP-FPM or CGI.
- A template, server handler file, frame header or footer, or error template
  that throws no longer leaves partial output in the response or an output
  buffer open.
- `Spider\Log\FileLogger` keeps the class, code, message, location and trace of
  an exception passed in the log context (a `Throwable` or the array Spider's
  error handlers pass), including previous exceptions. An entry that cannot
  be written goes to PHP's error log instead of being dropped, and an
  unknown minimum level is rejected; levels are case-insensitive and accept
  `warn`, `err`, `crit` and `emerg`.
- A queued job whose class no longer exists or whose payload is corrupt moves to
  the dead-letter store (database queue) or a `queue:<name>:undecodable` list
  (Redis queue) instead of crashing or vanishing, and `queue:work` keeps running
  when reserving a job fails.
- Storage paths are treated as file paths, not URLs: `LocalFilesystem` no longer
  maps 'Invoice #12.pdf' and 'Invoice #13.pdf' to the same file, and names with
  non-ASCII characters can be written.
- The sample application starts cleanly: `/` and `/login` are served by real
  controllers, 404 and 500 pages render from templates kept outside the web
  root, the layout loads only a local stylesheet (no remote fonts, no missing
  assets), and the search example ships an `articles` migration and an
  idempotent seeder. A functional test starts the application from an empty
  cache and checks every page it links to.
- The Redis throttle store counts every parallel failed login, and a Redis rate
  limit counter can no longer be left without an expiry.
- Database-backed rate limiting and login throttling count parallel requests
  exactly and no longer fail for a new client's parallel first requests. A
  refresh token can be rotated at most once, also under parallel requests.
- Requests with unusual paths, IPv6 Host literals or malformed Host headers no
  longer fail before the error handler runs; malformed ones get a 400 response.
  Static files in subdirectories of `Public/` are served by the built-in server,
  and the Authorization header is recovered from Apache rewrite variables.
- Migrations now apply all pending versions in one MySQL run, record a version
  only after its `up()` method succeeds, preserve the original failure, and
  roll back versions in deterministic order.
- Preserve route and group middleware in cached routes when registered through
  container service references. Route caching rejects direct middleware
  instances and ignores snapshots from the previous format.
- Remove the duplicate Composer script that caused an audit command warning. The
  built-in `composer audit` command remains available.
- `composer.lock` had resolved `symfony/console` and seven other `symfony/*`
  dev dependencies to 8.1.x releases requiring PHP >=8.4.1, because the lock
  file was generated on a PHP 8.5 machine with nothing constraining it to
  the project's own declared `>=8.2` minimum — `composer install` failed
  outright on every PHP 8.2/8.3 CI job. Pinned `config.platform.php` to
  `8.2.0` in `composer.json` so dependency resolution always targets the
  project's minimum supported version regardless of the actual PHP running
  composer, and regenerated the lock file under that constraint.
- `Spider\Path\SafePath::resolveInside()` false-positively rejected valid,
  non-traversing paths on macOS and Windows: for a not-yet-existing target,
  it built the candidate path from the raw base directory the caller
  passed in but compared it against `realpath()` of that same base — on a
  platform where the two differ (macOS's `/tmp` -> `/private/tmp` symlink,
  a short 8.3-style Windows temp path versus `realpath()`'s long form),
  the strings never shared a prefix and every legitimate path underneath
  the root was rejected as "escaping" it. Fixed by building the candidate
  from the canonicalized base throughout; also guards `realpath()`
  returning `false` for a non-existent base, which under `strict_types`
  would previously have thrown a `TypeError` instead of the intended
  null-return behavior.

### Security
- Refresh-token reuse detection also revokes the access tokens of the
  family: the access token issued with the refresh token at login and the
  ones issued by its rotations stop authenticating, so a stolen refresh
  token can no longer leave valid access tokens behind. A rotation stores
  its new pair before it consumes the presented token, so a replay detected
  while that rotation runs revokes the new pair as well.
- An incoming `X-Request-Id` or `traceparent` is kept only when the
  request came through a proxy listed in `TRUSTED_PROXIES`; otherwise a
  fresh value is generated. A client could choose the request id written
  to the logs and join an arbitrary trace. Deployments whose load balancer
  sets these headers must list it in `TRUSTED_PROXIES` to keep them. The
  new `Spider\Http\TrustedUpstream` tells whether a request came
  through a trusted proxy.
- STARTTLS refuses to start when the SMTP server sent more data after its
  STARTTLS reply. Those bytes arrive in plaintext before the handshake, and
  read afterwards they would pass for replies over TLS, so a man in the
  middle could inject SMTP responses.
- SMTP credentials are never sent over an unencrypted connection:
  `SmtpMailer` with `SmtpEncryption::None` and a username throws
  `SmtpException` before connecting unless the host is `localhost`,
  `127.0.0.1` or `::1`.
- Login throttling keys on the normalized, hashed login id: case and whitespace
  variants share one budget, and no login id is stored in the throttle table.
  Three budgets apply (per account and address, per account, per address), so
  a few guesses can no longer lock an owner out from every network, while
  changing address no longer escapes the account budget. Account attempts are
  counted before the password check, so parallel bursts cannot slip past
  the budget, a successful login no longer resets the address budget, and
  failures are forgotten an hour after the last one.
- Sessions start in strict mode with cookies only, so planted session ids are
  replaced instead of adopted (`RedisSessionHandler` implements `validateId()`
  and `updateTimestamp()` for this). The CSRF token rotates with the session
  id on login and logout, an empty CSRF token never validates, and the CSRF
  token is always stored through the configured session handler. The
  skeleton's session cookie is Secure whenever the request is HTTPS,
  including behind a trusted proxy.
- `X-Forwarded-For` and `X-Forwarded-Proto` are ignored unless the direct peer
  is listed in `TRUSTED_PROXIES`; until now any client could make a request
  look like HTTPS. Deployments behind a TLS-terminating proxy see `http` until
  they set `TRUSTED_PROXIES` (or resolve the client address in nginx).
- Alerts carry no login ids or client IP addresses, and
  `WebhookAlertNotifier` escapes `&`, `<` and `>` so alert text cannot inject
  chat mentions or links. The webhook URL is marked `#[\SensitiveParameter]`.
- Rotating `APP_KEY` no longer invalidates tokens and MFA recovery codes:
  hashes record their key version and stay valid while the old key is listed
  in `APP_PREVIOUS_KEYS`. The password pepper is separate from `APP_KEY`.
- Environment handling fails closed: configuration errors name the variable but
  never its value, and anything thrown outside the middleware pipeline is
  answered with a generic 500 by the new `Spider\Http\LastResortErrorHandler`
  (CLI: one line on STDERR, exit 1) instead of PHP's fatal error output with
  paths and traces. The front controller disables error display unless
  debugging and removes the `X-Powered-By` header.
- Log files no longer leak or forge data. The MySQL connection logs the number
  of bound values instead of the values, and replaces the values a driver
  error echoes with `'?'`. `FileLogger` redacts context keys that look
  secret, escapes line breaks so logged input cannot start an entry of its
  own, and creates files `0660` and directories `0770`. Parameters that carry
  passwords, tokens and keys are marked `#[\SensitiveParameter]`.
- Refresh tokens no longer authenticate requests: `BearerGuard` and
  `ApiKeyGuard` accept only access tokens unless configured otherwise. Failed
  authentication, rejected tokens and authorization denials now answer 401 or
  403 in both pipelines instead of a 500 reported as a critical error, and
  their messages are never shown.
- `Spider\Markdown\MarkdownParser` bounds the cost of parsing untrusted input.
  Input longer than the new `maxInputBytes` constructor option (default
  256 KiB) is rejected with the new `MarkdownLimitException` before any
  parsing. Block quotes and list items nest at most `maxNestingDepth` levels
  (default 100); a deeper marker stays in the text as paragraph content. The
  remaining parsing paths whose cost grew faster than the input (nested
  containers, brackets and links, link destinations and titles, reference
  definitions, code spans and raw HTML) are now linear, and peak memory at
  the default size stays under 128 MB. Invalid UTF-8 is replaced with U+FFFD
  before parsing.
- A 'scheme:' prefix in a storage path can no longer redirect a write to another
  directory. `LocalFilesystem` rejects : * ? " < > | and control characters on
  every OS, and `SafePath` refuses any path containing ':', which on Windows
  addresses an NTFS alternate data stream.
- The `min` and `max` validation rules compare numeric strings by value on
  fields declared `integer` or `numeric`, so bounds hold for form and query
  input (for example `integer|max:120` now rejects `'1000'`).
- Fixed an algorithmic-complexity (DoS) bug in `Spider\Markdown\Inline\InlineParser`'s
  emphasis delimiter-stack processing, found during an independent adversarial
  security review ahead of the 1.0.0 release: the algorithm rescanned the
  whole delimiter stack per closer with no lower bound (the spec's own
  "openers_bottom" optimization was missing), and separately rebuilt the
  stack array on every successful match. Together, an input with many
  delimiters that never pair (e.g. alternating `*_*_*_...`), or many small
  emphasis pairs in sequence, degraded quadratically — a ~64 KB adversarial
  paragraph pinned a PHP worker for tens of seconds, which the parser's own
  "safe to use on untrusted input" claim did not account for. Fixed by
  giving the delimiter stack its own doubly-linked structure (removal is now
  O(1) regardless of how much stack remains, mirroring the main node list's
  existing design) plus the spec's per-class lower-bound tracking. This made
  emphasis processing linear; the parser as a whole is bounded by the input
  size, nesting and memory limits in the entry above. Regression-guarded by
  `tests/Security/MarkdownDenialOfServiceTest.php`.
- `Spider\Database\Identifier::quote()`'s validation regex was missing the
  `D` modifier, so a trailing newline (`"col\n"`) passed validation — not
  exploitable as SQL injection (the newline sits inside the closing
  backtick, no early quote-close is possible), but an identifier validator
  should be exact. Also found during the same review.

### Added
- `docs/architecture/{auth,persistence,observability}.md`: three architecture
  pages for subsystems that previously had only auto-generated per-symbol API
  reference pages and no prose walking through how the pieces actually fit
  together — guards/`TokenService`/`Crypto`+`KeyRing`/`Gate`, the query
  builder's value-vs-identifier defense and migration runner, and
  tracing/metrics/health/alerting.

### Changed
- `Spider\Markdown` rewritten from a single-pass regex engine to a real two-phase
  CommonMark parser: `Spider\Markdown\Block\BlockParser` builds a block-structure
  tree following the spec's container-block algorithm (open blocks matched as
  deep as possible per line, then new block starts, with lazy paragraph
  continuation across blockquotes/list items), and `Spider\Markdown\Inline\InlineParser`
  resolves inline content via a delimiter-stack algorithm for emphasis and
  bracket-matching for links/images, both against the CommonMark 0.31.2 spec.
  `Spider\Markdown\Block\LineCursor` centralizes tab-stop-aware indentation
  handling (a tab expands to the next multiple of 4 only when consumed as
  structural indentation; a tab inside code content stays literal).
  `docs/api/` regenerated to match; `Spider\Markdown\MarkdownParser`'s public
  `parse(string): string` contract is unchanged.

### Security
- The Markdown engine keeps its existing safe-by-default posture through the
  rewrite: raw HTML (inline tags and HTML blocks) is recognized structurally
  per spec but rendered escaped, not passed through verbatim — a documented,
  intentional deviation from the spec, covered by
  `tests/Security/MarkdownRawHtmlSecurityTest.php`. Link/image/autolink
  destinations now use a deny-list of dangerous schemes (`javascript:`,
  `vbscript:`, `data:` outside images, `file:`) instead of the previous
  three-scheme allow-list, so legitimate schemes (`irc:`, `tel:`, custom
  schemes) resolve per spec while staying safe.

### Added
- `tests/Unit/Markdown/CommonMarkSpecTest.php` runs the engine against the
  official CommonMark 0.31.2 spec test suite (652 examples,
  `tests/Fixtures/Markdown/commonmark-spec-0.31.2.json`); 566 of the 588
  in-scope examples pass (the "HTML blocks" and "Raw HTML" sections are
  excluded outright for the reason above), with every other known gap listed
  and individually explained in the test's `KNOWN_GAPS` map rather than
  silently skipped.

### Added
- `deploy/nginx/spider.conf.template` and `deploy/apache/spider.conf.template`:
  environment-agnostic web server config templates, free of any
  machine-specific path, port, or socket. `scripts/setup-nginx.sh` and
  `scripts/setup-apache.sh` render a template for the local machine —
  auto-detecting the project root, package-manager prefix, and PHP-FPM
  socket — and install the result into the web server's own configuration
  directory, outside this repository. First-class local Nginx support
  alongside the existing Apache `.htaccess`.

### Changed
- Moved the front controller from the project root to `Public/index.php`,
  so a web server's document root can point at `Public/` directly instead
  of the project root with `Spider/`, `Private/`, `.env`, and `.git`
  excluded via rewrite rules — those paths are now structurally outside the
  web root rather than reachable-unless-denied. `Public/.htaccess` replaces
  the former root-level `.htaccess`, scoped accordingly (the `Spider|Private`
  denial rule is gone; it has nothing left to deny). `.php-cs-fixer.php` and
  `phpstan.neon` updated to the new path.

### Fixed
- `Spider\Config\EnvLoader` didn't strip a trailing inline comment from a
  `KEY=VALUE # comment` line — only a line starting with `#` was skipped —
  so a value silently absorbed everything after it, comment included. This
  broke `APP_ENV`, `APP_DEBUG`, and `LOG_LEVEL` for anyone following the
  documented quickstart, since `.env.example` itself uses that style.
  Values are now parsed quote-aware: a `#` inside a quoted value is kept
  verbatim, and an unquoted value ends at a `#` that opens the line or
  follows whitespace. Regression-guarded by
  `tests/Unit/Config/EnvLoaderTest.php`.
- `Private/Plugins`, which `bootstrap.php` requires via
  `PathProvider::setBasePath()`, didn't exist in the repository and wasn't
  created by anything at runtime — unlike `Private/Cache`/`Private/Logs`,
  which self-create on first write via `mkdir()` — so a fresh clone failed
  at boot with "Base path doesn't exist: plugins". Added the directory,
  tracked via `.gitkeep` since it starts empty.

## [1.0.0] - 2026-08-02

First stable release. The public API is now covered by [Semantic Versioning](https://semver.org/spec/v2.0.0.html):
a breaking change bumps the major version, and `UPGRADING.md` documents the deprecation
policy and support window going forward. Everything below was built across the ordered
path in the [execution plan](docs/execution-plan.md), Stage 0 through Stage 9.

### Added
- Project specifications, engineering standard, and documentation set.
- Baseline repository files (license, security policy, contribution guide).
- `.env`-based configuration loading (`Spider\Config\EnvLoader`) for secrets and per-environment settings.
- `composer.json`: PSR-4 autoload, PHP `>=8.2` requirement, `phpunit/phpunit`, `phpstan/phpstan`, and `friendsofphp/php-cs-fixer` as dev dependencies.
- `declare(strict_types=1)` in every PHP file.
- PHPStan (level 6) and php-cs-fixer (PSR-12) configuration; both run clean.
- A test suite skeleton under `tests/` (unit/integration/functional/contract/security) with an initial set of unit and security-regression tests.
- CI (`.github/workflows/ci.yml`): lint, static analysis, tests, and dependency audit across an `ubuntu-latest`/`macos-latest`/`windows-latest` × PHP 8.2/8.3 matrix.
- ADR-0001: PHP-FPM (shared-nothing) is the baseline execution model; see `docs/adr/0001-execution-model.md`.
- `Container` now implements PSR-11 with autowiring, tagged services, and contextual bindings.
- `Spider\Http\Message\{Stream,Uri,Response,ServerRequest,UploadedFile}`: a from-scratch PSR-7 implementation, plus PSR-17 factories under `Spider\Http\Factory`.
- The middleware pipeline is now PSR-15 (`Psr\Http\Server\MiddlewareInterface`), run by `Spider\Http\Middleware\MiddlewareQueue`.
- Routes support per-route and per-group middleware and prefix grouping via `RouteCollection::group()` — the basis for API versioning (e.g. a `/api/v1` group).
- `Spider\Database\Identifier` and `Spider\Database\ComparisonOperator`: allow-listed SQL identifiers and comparison operators for the query builder.
- `Spider\Clock\SystemClock` implements PSR-20; injected into `FileLogger` and `StaticFileServer` (the two places the framework core reads the current time) in place of `new \DateTimeImmutable('now')`/`time()`, so both are deterministically testable.
- ADR-0002: multi-tenancy is out of scope until a concrete tenant requirement exists; ADR-0003: Data Mapper/Repository over Active Record, so persistence never needs static/global access to a connection.
- `DatabaseInterface::transaction(callable $callback): mixed` — commits on a normal return, rolls back and re-throws on an exception; a nested call joins the outer transaction rather than starting a new one. Shared across drivers via `Spider\Database\TransactionalTrait`.
- `Spider\Database\ConnectionManager`: resolves named database connections lazily, so an application can configure more than one (a read replica, a legacy database) without any hard-coded static access.
- A migration system: `Spider\Database\Migration\{MigrationInterface,MigrationRegistry,MigrationRunner,MigrationStatus}`. A migration file returns a `MigrationInterface` instance directly (an anonymous class), discovered from one or more registered paths and applied/rolled back inside a transaction, tracked in a `migrations` table.
- Database seeding: `Spider\Database\Seeding\{SeederInterface,SeederRegistry,SeederRunner}`, each seeder running inside its own transaction.
- `Query` gains `join()`/`leftJoin()`/`rightJoin()` (identifier- and operator-validated, like `where()`), `offset()` (the property existed but had no setter and was never applied to the generated SQL — now wired in), aggregates (`count()`/`sum()`/`avg()`/`min()`/`max()`), and `paginate()` returning a `Paginator` value object.
- `Spider\Security\Crypto\{Crypto,KeyRing}`: a libsodium-backed facade over encrypt/decrypt (XChaCha20-Poly1305 AEAD), sign/verify (Ed25519), and hmac/hmacVerify (HMAC-SHA-256). Every operation derives a purpose-specific subkey from `KeyRing`'s current root key via HKDF, so one rotatable key per version serves all three purposes; ciphertext and signatures embed their key version so rotation keeps old material readable/verifiable. No custom cryptographic algorithm is used anywhere.
- `Spider\Security\Password\Argon2PasswordHasher`: argon2id hashing with an application-wide pepper applied via HMAC-SHA-256 before hashing; `needsRehash()` supports transparent upgrade of stored hashes when cost parameters change.
- `Spider\Security\Token\TokenService`: opaque, ≥256-bit tokens whose plaintext is shown once and never persisted — only their HMAC hash is stored. `resolve()` looks up by hash; `rotate()` implements refresh-token rotation with reuse detection (a single-use refresh token presented a second time revokes its entire family and throws `TokenReuseException`). Storage is behind `TokenRepositoryInterface`; `DatabaseTokenRepository` implements it on the query builder, with its own `tokens` table migration.
- `Spider\Security\Auth\{SessionGuard,BearerGuard,ApiKeyGuard}` implement `GuardInterface`: password login via the session, and token-based authentication from the `Authorization`/`X-Api-Key` headers (sharing resolve-from-request logic via `AbstractTokenGuard`). `SessionGuard::attempt()` runs a `password_verify()`-shaped check against a fixed dummy hash even for an unknown identifier and throws an identical message either way, so neither timing nor response content leaks account existence; a matching hash with outdated cost parameters is upgraded transparently on login.
- `Spider\Security\Auth\Throttle\{Throttler,DatabaseThrottleStore}`: exponential-backoff throttling per login identifier and per client IP, database-backed (with its own `login_throttle` table migration) rather than in-process, since PHP-FPM's shared-nothing model (ADR-0001) means per-worker memory would not persist between requests.
- `Spider\Http\Session\{SessionInterface,NativeSession}`: the one place `$_SESSION`/`session_*()` is touched, following the same seam pattern used for the request and formerly applied to `Nonce`/`DB` (audit finding F-07). `SessionGuard` rotates the session ID on both login and logout (fixation prevention) and enforces idle + absolute timeouts.
- `Spider\Security\Auth\CredentialStoreInterface`: the storage boundary between Guards and an application's own user model, implemented once per application.
- `Spider\Security\Authorization\Gate`: the single, deny-by-default authorization enforcement point (docs/auth-toolkit-spec.md §6's "complete mediation") — a resource type with no registered `PolicyInterface` is denied outright. `PolicyInterface::allows()` takes either a resource instance (object-level, anti-BOLA/IDOR) or a class-string (function-level, anti-BFLA) from the same shape. `OwnerPolicy` grants actions only to a resource's own owner, read from the instance itself, never a client-supplied id; `RolePolicy` is the RBAC baseline (ABAC needs no dedicated class — `PolicyInterface` is already general enough for an application's own attribute logic).
- A dedicated `/api/v1` pipeline (docs/security-and-api-spec.md Part I), entirely separate from the web pipeline: no session, CSRF, CSP, or HTML layout, assembled independently in `index.php` based on the request path.
- `Spider\Http\ProblemDetails` and `Spider\Http\Middleware\Api\ApiErrorMiddleware`: RFC 7807 `application/problem+json` error responses in place of the web pipeline's HTML/text. `ValidationException` maps to `422` with per-field errors; any other exception's message/trace goes only to the logger, never the client.
- `Spider\Validation\{Validator,ValidatorInterface}`: declarative pipe-delimited rule validation (`"required|string|max:255"`) against ten built-in rules, each a small `RuleInterface` implementation. `validate()` returns only the fields the schema declares, which doubles as mass-assignment protection.
- `Spider\Http\Middleware\Api\JsonBodyMiddleware`: parses an `application/json` request body ahead of validation with a maximum size (checked against `Content-Length` before the body is even read, and again against its actual length) and nesting depth, rejecting a violation with `413`/`400` before parsing completes.
- `Spider\Http\Middleware\Api\ApiAuthMiddleware`: requires an authenticated `Identity` from any `GuardInterface` (bearer or api-key), attaching it to the request as an attribute; `401` with `WWW-Authenticate` on failure, with an identical message whether a token was missing, malformed, expired, or revoked.
- `Spider\Http\Middleware\Api\CorsMiddleware`: an explicit origin allow-list, refusing at construction to combine a wildcard origin with credentials; a disallowed origin gets no CORS headers at all (including on preflight), so the browser blocks it rather than the server silently permitting it.
- `Spider\Http\RateLimit\{RateLimiterInterface,DatabaseRateLimiter}` and `Spider\Http\Middleware\Api\RateLimitMiddleware`: fixed-window rate limiting per authenticated identity or client IP, `429` + `Retry-After` over the limit, `X-RateLimit-Limit`/`Remaining` on every response. Database-backed (with its own `rate_limits` table migration) for the same shared-nothing reason as the Stage 4 login throttle store.
- `Spider\Http\Exception\{BadRequestHttpException,PayloadTooLargeHttpException,UnauthorizedHttpException,TooManyRequestsHttpException}` alongside the existing NotFound/Forbidden/MethodNotAllowed exceptions.
- A JSON `/api/v1/search` (reusing `SearchController`'s existing query, now validated) demonstrates the pipeline end-to-end.
- PSR-16 cache layer: `Spider\Cache\{AbstractCache,ArrayCache,FileCache}` (adopts `psr/simple-cache` directly, the same pattern as `psr/log`/`psr/container`/`psr/clock`). `ArrayCache` is in-memory/per-process; `FileCache` persists across requests, the shape PHP-FPM's shared-nothing model (ADR-0001) needs.
- `Spider\Routing\RouteCache` and `Spider\Config\ConfigCache` cache the compiled route table and merged configuration data (roadmap §1) so production doesn't rebuild/re-parse them on every request; both are consulted transparently in `bootstrap.php` (falling back to a fresh build when no cache is warm) and managed via the `route:cache`/`route:clear` and `config:cache`/`config:clear` console commands. `RouteCache` rejects a CALLBACK (closure) route — a closure is code, not data, and has no general serialization — with a clear error to convert it to a controller action. `Spider\Config\ArrayConfig` is the plain-array-backed `ConfigInterface` `ConfigCache::load()` returns; `FileConfig::all()` exports its merged settings for it to snapshot; `Route::getPath()` exposes the fully resolved path (including any group prefix) `RouteCache` needs to reconstruct routes.
- `Container` now reflects a class's constructor at most once per instance, memoizing the result (a "recipe": each parameter's type, nullability, default) instead of re-walking `ReflectionParameter`s on every autowire. `Container::warmRecipesFor()` computes recipes for a seed class list and everything it transitively autowires, for `Spider\Container\AutowiringCache` to persist; a `Container` constructed with a loaded recipe map skips reflection entirely for every class it covers — Stage 6's "compiled container" (roadmap §1), managed via `container:cache`/`container:clear`.
- `Spider\Http\Middleware\CorrelationIdMiddleware`: a correlation/request ID per request (reusing a trusted upstream's `X-Request-Id` when present and well-formed, generating one otherwise), attached as a request attribute and echoed back as a response header, so one request is traceable across logs, traces, and the security audit log (roadmap §6). `RequestLogMiddleware` includes it in every request-summary log line.
- `Spider\Http\Health\HealthController`: `/api/v1/health` (liveness — checks nothing external, so a database outage can't make an orchestrator kill an otherwise-healthy process) and `/api/v1/ready` (readiness — checks the database, `503` when unreachable). `RateLimitMiddleware` gained an `$except` path list (mirroring `FrameMiddleware`/`CsrfMiddleware`) specifically so `/api/v1/health` stays reachable even when the API is rate-limited.
- Lightweight, OTel-compatible tracing built directly on public wire formats rather than the OpenTelemetry SDK (a deliberate choice to avoid that SDK's weight — many sub-packages, protobuf/gRPC for its exporters): `Spider\Observability\Tracing\TraceContext` generates/parses a W3C Trace Context (`traceparent`) header; `Tracer`/`Span` implement start/end/attributes; `Spider\Http\Middleware\TracingMiddleware` starts a root span per request (continuing an incoming `traceparent` when valid), always ends/exports it via `try`/`finally` even when a downstream throws, and echoes the trace back via the response header. `LogSpanExporter` (default) writes spans to the application log; `OtlpHttpSpanExporter` POSTs the real OTLP/HTTP JSON format to a collector endpoint (`OTEL_EXPORTER_OTLP_ENDPOINT`, the standard OTel env var), built by hand from that public spec; both are designed to never throw.
- `Spider\Observability\Metrics\{MetricsInterface,InMemoryMetrics,PrometheusExporter}`: counters/gauges/a sum+count histogram simplification, rendered in the standard Prometheus text exposition format. `InMemoryMetrics` is deliberately process-scoped and not wired to an HTTP endpoint — under PHP-FPM's shared-nothing model it only reflects the current request, and neither APCu nor Redis (the usual shared backends for this) is a guaranteed-available extension of this framework; a deployment with a real shared store implements `MetricsInterface` against it and gets `PrometheusExporter` for free.
- `Spider\Observability\ErrorReporting\{ErrorReporterInterface,NullErrorReporter,LogErrorReporter}`: the seam for an external error-tracking service (Sentry and similar) or an alert channel (roadmap §6's SHOULD), with no concrete integration shipped. Both `ErrorMiddleware` and `ApiErrorMiddleware` forward a truly unexpected `Throwable` to the configured reporter, excluding an `HttpException`/`ValidationException` — those are expected, handled conditions, not the kind of error an external tracker needs paging for.
- The `spider` console: `Spider\Console\{Application,CommandInterface,Input,Output}` is the kernel (argv parsing, dispatch by name, help output) commands register against, run via the new `bin/spider` entry point. `make:controller` and `make:migration` scaffold a new controller/timestamped migration file. `route:cache`/`config:cache`/`container:cache` (and their `*:clear` counterparts) drive the caching work above from the command line.
- `Spider\Console\Scheduling\{CronExpression,ScheduledCommand,Schedule}`: a standard 5-field cron parser and a fluent builder (`->daily()`, `->hourly()`, `->dailyAt('13:30')`, `->cron(...)` for anything else) an application uses to define recurring tasks in `Private/App/schedule.php` (must return a `callable(Schedule): void`). `schedule:run` runs whatever's due through `ProcessRunnerInterface` and is meant to be invoked once a minute from a real system cron entry — it does not loop or sleep itself. No queue system: out of scope for this stage by explicit decision, since execution-plan.md's own Stage 6 steps don't call for one even though the broader roadmap does.
- `bootstrap.php`: `buildContainer()` is now shared by `index.php` and `bin/spider`, so route/config/database/logger/cache wiring is defined exactly once instead of duplicated between the HTTP front controller and the CLI console.
- `Spider\Redis\{RedisClientInterface,PredisClient}`: a Spider-owned, minimal Redis command interface backed by `predis/predis` (pure PHP, no `ext-redis` requirement) — `PredisClient` is the one place Predis's `__call()`-dispatched commands are resolved into explicit, typed methods.
- Redis-backed adapters alongside their existing database/file counterparts: `Spider\Cache\RedisCache` (PSR-16), `Spider\Http\Session\RedisSessionHandler` (native `\SessionHandlerInterface`, wired into `NativeSession` via `session_set_save_handler()`), `Spider\Http\RateLimit\RedisRateLimiter`, `Spider\Security\Auth\Throttle\RedisThrottleStore` — all sharing the same contract as their Stage 4–6 counterparts, so an application swaps stores without touching call sites (roadmap §3/§7's "pluggable backends" / "multi-server scaling works").
- `Spider\Queue\{JobInterface,QueueEnvelope,QueuedJob,RetryPolicy,QueueInterface}`: the queue abstraction (roadmap §3). Jobs are reserved via `pop()`, not destructively removed, so a worker crash mid-job doesn't lose it; `RetryPolicy` is exponential backoff with a max-attempts cutoff. `Spider\Queue\DatabaseQueue` (two new tables, `queue_jobs`/`queue_dead_letters`) and `Spider\Queue\RedisQueue` (a LIST/ZSET/HASH combination) are the two drivers, both using a visibility timeout so an abandoned reservation becomes eligible again, and both moving a job to a dead-letter store once `RetryPolicy` is exhausted. Concurrency safety in both is best-effort (conditional update / non-atomic sweep) rather than `SELECT ... FOR UPDATE SKIP LOCKED`, documented as such — SQLite has no row-level locking at all.
- `Spider\Console\Command\QueueWorkCommand` (`queue:work`): the pop/handle/delete-or-release worker loop, with `--once`/`--max-jobs=N` bounded-run modes so it can be scheduled as `queue:work --once` from `schedule.php` instead of needing a long-lived process (roadmap §3's "scheduler wiring").
- `Spider\I18n\{Translator,TranslatorInterface,Locale,PluralRules,MessageLoaderInterface,FileMessageLoader}`: translation (dot-path keys against per-locale message files, `:placeholder` substitution, fallback-locale support), CLDR-category pluralization, and locale/timezone handling (roadmap §5's MUST). `PluralRules` is a hand-rolled, not full-CLDR-data, rule set: the English-style one/other default plus the verified Russian/Ukrainian one/few/many/other family; other locales fall back to the two-category default, documented as not universally correct (e.g. Arabic's six categories aren't covered).
- `Spider\Mail\{MailerInterface,Email,Address,NullMailer,LogMailer}` and `Spider\Mail\Smtp\SmtpMailer`: a mailer abstraction (roadmap §5's SHOULD) with a hand-rolled RFC 5321 SMTP client over a raw socket — no PHPMailer/Symfony Mailer — behind an `SmtpConnectionInterface` so the protocol flow (EHLO, STARTTLS, AUTH LOGIN, MAIL FROM/RCPT TO/DATA, dot-stuffing) is unit-tested against a scripted fake connection. Bodies are base64-encoded; non-ASCII subjects/display names get RFC 2047 encoded-words.
- `Spider\Filesystem\{FilesystemInterface,LocalFilesystem}` and `Spider\Filesystem\S3\{S3Filesystem,SigV4Signer}`: a storage abstraction (roadmap §5's SHOULD, "local + S3-compatible... used by uploads"). `LocalFilesystem` reuses `SafePath`'s traversal guard; `S3Filesystem` talks to any path-style S3-compatible endpoint, signed with a hand-rolled AWS SigV4 implementation (no aws-sdk-php) over `Spider\Filesystem\Http\StreamHttpClient` (PHP's stream wrapper, no curl/PSR-18 dependency).
- `bootstrap.php` wires `QueueInterface`/`TranslatorInterface`/`MailerInterface`/`FilesystemInterface`: the database-backed queue driver and local filesystem are the unconditional defaults (no Redis/S3 server assumed available); `MailerInterface` defaults to `LogMailer` unless `MAIL_HOST` is set, `FilesystemInterface` to `LocalFilesystem` unless `S3_BUCKET` is set — the same "off/local unless configured" default already used for `Tracer`'s OTLP exporter.
- `GOVERNANCE.md` (maintainer roles, decision rights), `UPGRADING.md` (SemVer policy, LTS/support window, deprecation policy), a formal RFC process (`docs/contributing/rfc-process.md`), and a Developer Certificate of Origin sign-off requirement (`docs/contributing/dco.md`) — roadmap §8's release/governance process. GitHub issue templates (bug report, feature request, RFC) and a pull request template.
- `docs/getting-started/{installation,quickstart}.md` and `docs/architecture/{kernel,container,routing}.md`: the remaining documentation set from roadmap §8/execution-plan.md Stage 8 step 1, describing this repository's actual layout, `bootstrap.php`'s two-pipeline assembly, and the real `Container`/`Route`/`RouteCollection` APIs.
- `docs/extending/plugin-tutorial.md`: a worked example against the plugin contract specified in `docs/plugin-architecture.md` (`PluginInterface::register()`/`boot()` over `Spider\Container\ContainerInterface`), clearly marked as the planned design — `Spider\Plugin\PluginInterface` itself is not implemented yet.
- `scripts/generate_api_docs.php` regenerates `docs/api/`: one page per public class/interface/enum/trait under `Spider/`, one entry per method it declares itself, plus a real per-namespace index at `docs/api/README.md` (roadmap §8's "the `docs/api/` reference, every public function").
- `Spider\Compliance\{Pii,FieldEncrypter}`: a `#[Pii]` property attribute and a reflection-driven helper that encrypts/decrypts every `#[Pii]`-tagged string property on an object in place via `CryptoInterface` (roadmap §7's PII classification / field-level encryption).
- `Spider\Compliance\Consent\{ConsentLoggerInterface,DatabaseConsentLogger}`, `Spider\Compliance\Erasure\{ErasureRegistryInterface,ErasureRegistry}`, `Spider\Compliance\Retention\{RetentionPolicyInterface,FixedTtlRetentionPolicy}`: GDPR building blocks (roadmap §7) — an append-only consent audit trail (its own `consent_log` migration), a right-to-erasure handler registry, and a generic fixed-TTL retention rule.
- `Spider\Security\Audit\{AuditLoggerInterface,Psr3AuditLogger}`: a dedicated "who did what, when, on what resource" security audit logger (execution-plan.md Stage 8 step 4), structured as JSON with object/array context values sanitized before logging so an accidental object reference can't leak internal state into the log.
- `Spider\Security\Auth\Mfa\{TotpProvider,TotpSecretRepositoryInterface,RecoveryCodeGenerator,RecoveryCode,Base32,MfaProviderInterface,PasskeyProviderInterface,MfaRequiredException}`: auth-toolkit-spec.md A5 — RFC 6238 TOTP (hand-rolled HMAC-SHA1 + a hand-rolled RFC 4648 base32 codec, both verified against their RFCs' own published test vectors) and hashed recovery codes (hashed via `CryptoInterface::hmac()`, the same primitive `TokenService` hashes opaque tokens with). `TotpSecretRepositoryInterface` is application-owned storage, the same boundary `CredentialStoreInterface` already draws for passwords; `PasskeyProviderInterface` is an interface only — WebAuthn/passkey verification is not implemented.
- `INCIDENT_RESPONSE.md`: severity matrix, response process, postmortem template, and disclosure policy (security-and-api-spec.md §II.7's MUST "maintain an incident-response runbook" — nothing existed here before).
- `Spider\Observability\Alerting\{AlertNotifierInterface,AlertSeverity,NullAlertNotifier,WebhookAlertNotifier}`: the "alerting hooks" §II.7 asks the audit log to provide, distinct from `ErrorReporterInterface` (that one's for unexpected errors; this one's for events working exactly as designed that still need a human's attention). `WebhookAlertNotifier` POSTs a Slack-compatible payload over PHP's own stream wrapper — no vendor SDK. Wired as an optional constructor dependency (defaulting to a no-op) into `TokenService` (fires Critical on refresh-token reuse) and `Throttler` (fires Warning exactly once per lockout episode, not on every subsequent failed attempt, to avoid alert fatigue) — both backward compatible, no existing call site needed to change.
- SBOM generation (`cyclonedx/cyclonedx-php-composer`) and CI jobs for secret scanning (gitleaks) and SAST (semgrep, `p/php` + `p/security-audit` rulesets) — security-and-api-spec.md §II.8/§II.9's supply-chain and CI-gate requirements, previously entirely absent from `.github/workflows/ci.yml`.
- `Tests\Unit\Http\Middleware\SecurityHeadersMiddlewareTest`: baseline security headers and CSP nonce injection had no dedicated test.
- `tests/Security/AsvsSecurityTestSuiteTest.php` is now also a traceability index: a table mapping each ASVS control it doesn't assert on directly to the dedicated test file that already covers it (`GateTest` for deny-by-default, `CorsMiddlewareTest` for fail-closed CORS, `SessionGuardTest` for anti-enumeration and session rotation, `ThrottlerTest`, `TotpProviderTest`, `RateLimitMiddlewareTest`, `SafePathTraversalTest`, `IdentifierTest`) rather than duplicating their assertions.
- `scripts/build_docs_site.php` (`composer docs:build`): renders every page under `docs/` to static HTML using Spider's own `Spider\Markdown\MarkdownParser` — no Node.js toolchain, no external site generator — with a generated sidebar (from `docs/reference-index.md`'s registry) and internal `.md` links rewritten to `.html`. Output goes to `build/docs-site/` (gitignored, a build artifact, never committed). `docs/{getting-started,architecture,extending,contributing}/README.md`: the category index pages every page's breadcrumb already linked to, but which didn't exist until now.
- `skeleton/spider-plugin/`: a copyable starting point for a plugin, matching `docs/plugin-architecture.md`'s Appendix A example (adjusted to the real `spider/framework` package name and `Spider\Container\ContainerInterface`) — execution-plan.md Stage 8 step 1's "plugin authoring tutorial **+ skeleton repo**," as a template inside this repository rather than a separate one.

### Changed
- Framework core comments cleaned and standardized for an open-source release.
- `Spider/HTTP` and `Spider/MVC` renamed to `Spider/Http` and `Spider/Mvc` to match their declared namespaces, fixing a boot failure on case-sensitive filesystems.
- Log channel and minimum level now follow `APP_ENV`/`LOG_LEVEL`: production defaults to `WARNING`, so SQL text and parameters are no longer written to disk outside development.
- The empty-prefix autoloader registration for `Private/Plugins` was removed from `index.php`; it conflicted with PSR-4 and had no contract or discovery behind it.
- `index.php` bootstraps via Composer's autoloader instead of the hand-rolled `Spider\Autoload\Autoloader`, now removed.
- `Spider\Log\LoggerInterface`/`LogLevel` (a hand-rolled PSR-3 lookalike) are gone; every consumer depends on `psr/log` directly.
- Controllers now return `Psr\Http\Message\ResponseInterface` from their action methods instead of mutating a passed-in response; `AbstractController::render()`/`json()`/`redirect()` build and return a new response.
- The static `Spider\Database\DB` facade and the `$GLOBALS`-backed `Nonce` are gone; both are container-managed, request-scoped services now (closes audit finding F-07).
- `AuthEnforceMiddleware` now depends on `Spider\Security\Auth\GuardInterface` instead of the removed `AuthInterface`.
- `Spider\Database\MySQL\Connection` now connects lazily on first query/transaction instead of in its constructor, so building it — as part of assembling a request pipeline, before any request-level error handling is active — never touches the network; only an actual query can fail against an unreachable database, and it now does so inside whatever try/catch is already handling that request.
- `index.php`'s container wiring moved into `bootstrap.php`'s `buildContainer()`; `index.php` now holds only the two pipeline arrays and request/response handling that has no CLI equivalent.
- `DatabaseInterface`'s factory depends on `Spider\Config\ConfigInterface` instead of the concrete `FileConfig`, so a warm config cache (once `config:cache` has been run) is what it actually reads.

### Fixed
- `SafePath::resolveInside()` now rejects an embedded null byte reliably: `parse_url()` silently rewrites `\0` to `_`, which made the previous check (run on its output) unreachable.
- `index.php` wired `ErrorMiddleware` with the wrong argument, so the configured error templates were never applied; it now receives the full template map.
- `index.php` passed `RoutingMiddleware` a third constructor argument its constructor does not accept; removed.
- `RequestLogMiddleware` and `RoutingMiddleware` each carried a `method_exists()` guard against a method already guaranteed by the interface/class; removed as dead code.
- `SessionAuth::check()` no longer performs a redundant `!== null` check after `isset()`, which can never be false when `isset()` is true.
- Fixed several latent `strict_types` hazards: an implicit-nullable parameter (`callable $callback = null`, deprecated as of PHP 8.4), and a handful of call sites where `json_decode()`/`json_encode()`/`preg_split()` could return `false`/`null` into a strictly-typed `string`/`array` parameter or return position.
- `Query::where()`'s 2-arg/3-arg shorthand distinguished its forms by "is the value null", so `where($col, 9)` threw a `TypeError` and `where($col, '=', null)` silently bound the operator string as the value instead of `NULL`; now distinguished by argument count.
- `SecurityHeadersMiddleware` sat below `ErrorMiddleware` in the pipeline, so a caught exception's response skipped its header-setting code entirely — every error response shipped with no CSP or other security headers. Fixed by reordering.
- `RoutingMiddleware` never delegated to the next handler, so `FrameMiddleware` — positioned after it — was unreachable and never ran; the header/footer layout wrap has never actually applied. Fixed by reordering so `FrameMiddleware` wraps routing and error handling instead of sitting inside them.
- The same class of ordering bug, found again while assembling the new API pipeline: `ApiErrorMiddleware` sat below `SecurityHeadersMiddleware`/`CorsMiddleware`, so an exception it caught would produce a response with neither header set. Fixed by reordering; pinned down by `ApiMiddlewarePipelineTest`, mirroring the existing `MiddlewarePipelineTest`. A live boot smoke test (`php -S` + `curl`) also caught the two API-only middleware arrays being built unconditionally regardless of which pipeline actually ran, eagerly resolving the database-backed rate limiter (and thus a database connection) on every request, web included.
- The dead `/api` route (`GET /api` → a `public/api.php` that does not exist in this checkout) is removed, replaced by the real `/api/v1` group.
- `/api/v1/ping` (a Stage 5 smoke-test placeholder) is replaced by the proper `/api/v1/health`/`/api/v1/ready` liveness/readiness split.
- The ASVS security test suite referenced classes that don't exist (`Argon2idHasher`, `SodiumCrypto` — the real names are `Argon2PasswordHasher`, `Crypto`) and lived under an unregistered `tests/Feature` directory, so it never actually ran; corrected and moved to `tests/Security`, one of the suites CI gates on.
- `scripts/generate_api_docs.php`'s PHPDoc parser split `@param`/`@return`/`@throws` on the first whitespace character, which breaks on any generic type containing a space (e.g. `array<class-string, list<array{...}>>` came out as two mismatched, unreadable halves) and left literal `*` characters in class-level descriptions from incorrect star-margin stripping. Also silently overwrote a page on a short-class-name collision with no warning, and lost 8 classes to a Windows-path handling bug in its FQCN-from-filepath computation. `docs/api/README.md` was a placeholder ("Classes will be listed here"); it is now a real, generated index.
- `docs/getting-started/installation.md` described installing Spider via a nonexistent `yeoblyv/spider-skeleton` Composer package into a generic `src/`/`public/`/`config/`/`storage/` layout and wrong environment variable names (`DB_DATABASE`/`DB_USERNAME`/`DB_PASSWORD`, none of which exist) — none of it matched this repository. Rewritten to describe cloning and configuring this repository as-is.
- `docs/extending/plugin-tutorial.md` invented a `Spider\Application` class and a `register($app)`/`name()` API that doesn't exist anywhere in the codebase, and referenced the wrong Composer package name (`yeoblyv/spider` instead of `spider/framework`). Rewritten against the actual contract specified in `docs/plugin-architecture.md`, with a note that the plugin system itself is not implemented yet.
- `docs/reference-index.md` was missing rows for several pages already on disk, had one page's status contradicting its own front matter, and was missing a blank line before its own "Rules" heading.
- `Spider\Markdown\MarkdownInlineParser` had two related bugs, both surfaced by actually rendering the docs corpus with it for the first time (`scripts/build_docs_site.php`): its inline-code handler re-escaped already-escaped text, double-escaping any `<`/`>` inside a code span (`array<int>` rendered as the literal text `array&lt;int&gt;` instead of `array<int>`); and a later bold/italic pass re-scanned already-rendered code-span HTML, so a literal `_` inside one (e.g. `` `__construct` ``) could be consumed as an emphasis marker. Code spans are now protected behind a placeholder token until every other inline transform has run.
- `Spider\Markdown\MarkdownHeaderBlockParser` never gave a heading an `id`, so none of the `#anchor`-style links used throughout the docs (`{#custom-anchor}` for API reference pages, plain auto-generated slugs everywhere else) actually resolved to anything in rendered HTML. Now generates a kebab-case slug per heading (de-duplicated within a document) unless an explicit `{#anchor}` suffix is present, which takes precedence.

### Security
- Documented threat model and defense-in-depth program (see `docs/security-and-api-spec.md`).
- Removed the database password from `config.ini`/`conf.json`; it is now read exclusively from the environment.
- `StaticFileServer` no longer executes `.php` files it discovers; static assets are served as bytes only, and PHP handlers run exclusively through explicit routes.
- `SafePath` null-byte bypass (see Fixed) closed, with a permanent regression test under `tests/Security/`.
- SQL identifiers (table/column names) and `where()` operators in the query builder are now allow-listed rather than interpolated verbatim (closes audit finding F-06); regression tests under `tests/Security/`.
- PSR-7 header names/values are validated against RFC 7230 token syntax and embedded CR/LF/NUL on every write — a header-injection (request/response-splitting) control, not just formatting.
- Auth foundations (docs/auth-toolkit-spec.md phases A1–A4): passwords are argon2id + pepper, never reversible; tokens are opaque and stored only as an HMAC hash, never their plaintext. A full dump of the `tokens`/`login_throttle` tables yields no usable credential — see the Added section above for `Crypto`, `PasswordHasher`, `TokenService`, Guards, throttling, and the `Gate`/`Policy` authorization layer.
- Secure REST API server (docs/security-and-api-spec.md Part I, phases S1–S3): a dedicated, stateless, token-authenticated pipeline; RFC 7807 error responses that never leak an internal exception's message, file, or trace to the client; a validation layer that doubles as mass-assignment protection; request body size/depth limits; strict CORS (fail closed on a disallowed origin); rate limiting on every API route.
- `Spider\Mail\{Address,Email}` reject an embedded CR/LF in an email address, display name, or subject — the classic SMTP/mail-header injection vector (e.g. a display name of `"Bob\r\nBcc: attacker@evil.com"` smuggling an extra header/recipient into the message).
- `Spider\Filesystem\LocalFilesystem` routes every path through `SafePath::resolveInside()` before touching disk, since a storage path is just as capable of carrying `../../etc/passwd` as a request path if it originates from e.g. an upload's original filename.
- `Spider\Filesystem\S3\SigV4Signer`'s implementation is checked in `SigV4SignerTest` against an independently-computed expected signature (canonical request → string-to-sign → HMAC key derivation, derived fresh in the test from AWS's documented algorithm rather than by calling into the signer itself), not just self-consistency.
- `Psr3AuditLogger::log()` passed `json_encode()`'s `string|false` return straight into a strictly-typed PSR-3 logger parameter — the same `strict_types` hazard class already fixed once in Stage 2 (see Fixed above). Now uses `JSON_THROW_ON_ERROR`, matching every other `json_encode()` call site in the codebase: an audit entry that fails to serialize surfaces as an exception instead of silently passing `false` where a string was expected.
- `Spider\Security\Auth\Mfa\TotpProvider`'s RFC 6238 implementation is checked against RFC 6238 Appendix B's own published test vectors (three timestamps, HMAC-SHA1, 8-digit codes), and its base32 codec against RFC 4648 §10's own vectors — not just internal self-consistency.
- CI now gates on secret scanning (gitleaks) and SAST (semgrep) on every push (security-and-api-spec.md §II.9's MUST), and publishes an SBOM per build. `cyclonedx/cyclonedx-php-composer`'s Composer plugin is explicitly allow-listed in `composer.json` (`config.allow-plugins`) — a deliberate, documented trust decision for a single-purpose, official OWASP CycloneDX tool, not a blanket plugin allowance.
- `TokenService`'s refresh-token reuse detection and `Throttler`'s lockout now fire a Critical/Warning alert respectively (see Added) instead of only writing to the application log — the detection itself is unchanged, this is strictly an additional notification path.

### Removed
- `AGENTS.md`, and every citation of it across `docs/`, `README.md`, and `CONTRIBUTING.md`; the practical conventions it stated for contributors (strict typing, PSR-12, PHPDoc, tests) are now stated inline where they were previously linked.
- The unused, write-only `Route::$paramRegex` property.
- `Spider\Security\{AuthInterface,SessionAuth}`, a pre-PSR-7 placeholder that read `$_SESSION` directly with no throttling, timeout, or fixation handling; superseded by `Spider\Security\Auth\{GuardInterface,SessionGuard}`.

---

Spider has been in development since 2022.

[Unreleased]: https://github.com/yeoblyv/spider/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/yeoblyv/spider/releases/tag/v1.0.0
