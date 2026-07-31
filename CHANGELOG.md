# Changelog

All notable changes to Spider are documented here.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

Spider is pre-1.0 and under active development toward its first stable release.
Until `1.0.0`, the public API may change. See the [execution plan](docs/execution-plan.md)
for the ordered path to release.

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

### Changed
- Framework core comments cleaned and standardized for an open-source release.
- `Spider/HTTP` and `Spider/MVC` renamed to `Spider/Http` and `Spider/Mvc` to match their declared namespaces, fixing a boot failure on case-sensitive filesystems.
- Log channel and minimum level now follow `APP_ENV`/`LOG_LEVEL`: production defaults to `WARNING`, so SQL text and parameters are no longer written to disk outside development.
- The empty-prefix autoloader registration for `Private/Plugins` was removed from `index.php`; it conflicted with PSR-4 and had no contract or discovery behind it.
- `index.php` bootstraps via Composer's autoloader instead of the hand-rolled `Spider\Autoload\Autoloader`, now removed.
- `Spider\Log\LoggerInterface`/`LogLevel` (a hand-rolled PSR-3 lookalike) are gone; every consumer depends on `psr/log` directly.
- Controllers now return `Psr\Http\Message\ResponseInterface` from their action methods instead of mutating a passed-in response; `AbstractController::render()`/`json()`/`redirect()` build and return a new response.
- The static `Spider\Database\DB` facade and the `$GLOBALS`-backed `Nonce` are gone; both are container-managed, request-scoped services now (closes audit finding F-07).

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

### Security
- Documented threat model and defense-in-depth program (see `docs/security-and-api-spec.md`).
- Removed the database password from `config.ini`/`conf.json`; it is now read exclusively from the environment.
- `StaticFileServer` no longer executes `.php` files it discovers; static assets are served as bytes only, and PHP handlers run exclusively through explicit routes.
- `SafePath` null-byte bypass (see Fixed) closed, with a permanent regression test under `tests/Security/`.
- SQL identifiers (table/column names) and `where()` operators in the query builder are now allow-listed rather than interpolated verbatim (closes audit finding F-06); regression tests under `tests/Security/`.
- PSR-7 header names/values are validated against RFC 7230 token syntax and embedded CR/LF/NUL on every write — a header-injection (request/response-splitting) control, not just formatting.

### Removed
- `AGENTS.md`, and every citation of it across `docs/`, `README.md`, and `CONTRIBUTING.md`; the practical conventions it stated for contributors (strict typing, PSR-12, PHPDoc, tests) are now stated inline where they were previously linked.
- The unused, write-only `Route::$paramRegex` property.

---

Spider has been in development since 2022.

[Unreleased]: https://github.com/yeoblyv/spider/commits/main
