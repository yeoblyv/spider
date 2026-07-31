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

### Changed
- Framework core comments cleaned and standardized for an open-source release.
- `Spider/HTTP` and `Spider/MVC` renamed to `Spider/Http` and `Spider/Mvc` to match their declared namespaces, fixing a boot failure on case-sensitive filesystems.
- Log channel and minimum level now follow `APP_ENV`/`LOG_LEVEL`: production defaults to `WARNING`, so SQL text and parameters are no longer written to disk outside development.

### Security
- Documented threat model and defense-in-depth program (see `docs/security-and-api-spec.md`).
- Removed the database password from `config.ini`/`conf.json`; it is now read exclusively from the environment.
- `StaticFileServer` no longer executes `.php` files it discovers; static assets are served as bytes only, and PHP handlers run exclusively through explicit routes.

### Removed
- `AGENTS.md`, and every citation of it across `docs/`, `README.md`, and `CONTRIBUTING.md`; the practical conventions it stated for contributors (strict typing, PSR-12, PHPDoc, tests) are now stated inline where they were previously linked.

---

Spider has been in development since 2022.

[Unreleased]: https://github.com/yeoblyv/spider/commits/main
