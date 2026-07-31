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

### Changed
- Framework core comments cleaned and standardized for an open-source release.
- `Spider/HTTP` and `Spider/MVC` renamed to `Spider/Http` and `Spider/Mvc` to match their declared namespaces, fixing a boot failure on case-sensitive filesystems.
- Log channel and minimum level now follow `APP_ENV`/`LOG_LEVEL`: production defaults to `WARNING`, so SQL text and parameters are no longer written to disk outside development.
- `StaticFileServerInterface`/`StaticFileServer` now depend on `ResponseInterface` instead of the concrete `Response` class, matching the rest of the middleware pipeline.
- The empty-prefix autoloader registration for `Private/Plugins` was removed from `index.php`; it conflicted with PSR-4 and had no contract or discovery behind it.

### Fixed
- `SafePath::resolveInside()` now rejects an embedded null byte reliably: `parse_url()` silently rewrites `\0` to `_`, which made the previous check (run on its output) unreachable.
- `index.php` wired `ErrorMiddleware` with the wrong argument, so the configured error templates were never applied; it now receives the full template map.
- `index.php` passed `RoutingMiddleware` a third constructor argument its constructor does not accept; removed.
- `RequestLogMiddleware` and `RoutingMiddleware` each carried a `method_exists()` guard against a method already guaranteed by the interface/class; removed as dead code.
- `SessionAuth::check()` no longer performs a redundant `!== null` check after `isset()`, which can never be false when `isset()` is true.
- Fixed several latent `strict_types` hazards: an implicit-nullable parameter (`callable $callback = null`, deprecated as of PHP 8.4), and a handful of call sites where `json_decode()`/`json_encode()`/`preg_split()` could return `false`/`null` into a strictly-typed `string`/`array` parameter or return position.

### Security
- Documented threat model and defense-in-depth program (see `docs/security-and-api-spec.md`).
- Removed the database password from `config.ini`/`conf.json`; it is now read exclusively from the environment.
- `StaticFileServer` no longer executes `.php` files it discovers; static assets are served as bytes only, and PHP handlers run exclusively through explicit routes.
- `SafePath` null-byte bypass (see Fixed) closed, with a permanent regression test under `tests/Security/`.

### Removed
- `AGENTS.md`, and every citation of it across `docs/`, `README.md`, and `CONTRIBUTING.md`; the practical conventions it stated for contributors (strict typing, PSR-12, PHPDoc, tests) are now stated inline where they were previously linked.
- The unused, write-only `Route::$paramRegex` property.

---

Spider has been in development since 2022.

[Unreleased]: https://github.com/yeoblyv/spider/commits/main
