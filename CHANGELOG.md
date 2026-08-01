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
- `/api/v1/ping` and a JSON `/api/v1/search` (reusing `SearchController`'s existing query, now validated) demonstrate the pipeline end-to-end.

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

### Security
- Documented threat model and defense-in-depth program (see `docs/security-and-api-spec.md`).
- Removed the database password from `config.ini`/`conf.json`; it is now read exclusively from the environment.
- `StaticFileServer` no longer executes `.php` files it discovers; static assets are served as bytes only, and PHP handlers run exclusively through explicit routes.
- `SafePath` null-byte bypass (see Fixed) closed, with a permanent regression test under `tests/Security/`.
- SQL identifiers (table/column names) and `where()` operators in the query builder are now allow-listed rather than interpolated verbatim (closes audit finding F-06); regression tests under `tests/Security/`.
- PSR-7 header names/values are validated against RFC 7230 token syntax and embedded CR/LF/NUL on every write — a header-injection (request/response-splitting) control, not just formatting.
- Auth foundations (docs/auth-toolkit-spec.md phases A1–A4): passwords are argon2id + pepper, never reversible; tokens are opaque and stored only as an HMAC hash, never their plaintext. A full dump of the `tokens`/`login_throttle` tables yields no usable credential — see the Added section above for `Crypto`, `PasswordHasher`, `TokenService`, Guards, throttling, and the `Gate`/`Policy` authorization layer.
- Secure REST API server (docs/security-and-api-spec.md Part I, phases S1–S3): a dedicated, stateless, token-authenticated pipeline; RFC 7807 error responses that never leak an internal exception's message, file, or trace to the client; a validation layer that doubles as mass-assignment protection; request body size/depth limits; strict CORS (fail closed on a disallowed origin); rate limiting on every API route.

### Removed
- `AGENTS.md`, and every citation of it across `docs/`, `README.md`, and `CONTRIBUTING.md`; the practical conventions it stated for contributors (strict typing, PSR-12, PHPDoc, tests) are now stated inline where they were previously linked.
- The unused, write-only `Route::$paramRegex` property.
- `Spider\Security\{AuthInterface,SessionAuth}`, a pre-PSR-7 placeholder that read `$_SESSION` directly with no throttling, timeout, or fixation handling; superseded by `Spider\Security\Auth\{GuardInterface,SessionGuard}`.

---

Spider has been in development since 2022.

[Unreleased]: https://github.com/yeoblyv/spider/commits/main
