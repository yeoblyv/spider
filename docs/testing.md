---
id: spec.testing
title: Testing Strategy & Procedure
slug: /spec/testing
category: Specification
since: 1.0.0
status: draft
---

[Docs](./README.md) / [Specification](./README.md) / **Testing**

# Testing Strategy & Procedure

![status](https://img.shields.io/badge/status-draft-9e9e9e)
![framework](https://img.shields.io/badge/PHPUnit-10.x-3c9cd7)
![coverage](https://img.shields.io/badge/line%20coverage-%E2%89%A580%25-2ea44f)
![security](https://img.shields.io/badge/security%20tests-required-b91c1c)

This page describes the Spider test suites, how to run them, and the checks required to merge a pull request.

## On this page

- [Goals & principles](#1-goals--principles)
- [Test taxonomy](#2-test-taxonomy)
- [Security test suite](#3-security-test-suite)
- [Determinism & isolation](#4-determinism--isolation)
- [Conventions](#5-conventions)
- [Tooling & configuration](#6-tooling--configuration)
- [Coverage & quality gates](#7-coverage--quality-gates)
- [CI integration](#8-ci-integration)
- [Procedure & workflow](#9-procedure--workflow)
- [What to test per component](#10-what-to-test-per-component)
- [Definition of Done](#definition-of-done)
- [Planned for 1.x](#planned-for-1x)
- [References](#references)

---

## 1. Goals & principles

- **Tests are the specification.** Behaviour — including security behaviour — is defined by tests, not by prose alone.
- **Fast, deterministic, isolated.** Unit tests avoid external services; functional tests use a local PHP server, and MySQL tests use a CI service. Tests control time where needed and clean up their temporary files. A flaky test is a bug.
- **Test the contract, not the implementation.** Assert observable behaviour so tests survive refactoring.
- **Cover error paths.** The unhappy path (exceptions, denials, invalid input) is tested at least as thoroughly as the happy path.
- **Check behavior with assertions.** Coverage shows which lines the suites exercise ([§7](#7-coverage--quality-gates)).

## 2. Test taxonomy

A layered pyramid: many fast unit tests, fewer integration tests, a thin layer of full-stack tests.

| Layer | Scope | Speed | Notes |
|---|---|---|---|
| **Unit** | One class in isolation, collaborators faked | ms | Router, Container, Query builder, `SafePath`, `PathPattern`, config/Markdown parsers, value objects |
| **Integration** | Several components together | tens of ms | Middleware pipeline, container wiring, config loading, DB layer against SQLite `:memory:` locally and MySQL 8.0 and 8.4 in CI |
| **Functional (HTTP and CLI)** | Application entry points, kernel pipeline and child processes | seconds | PHP built-in server, console commands and API endpoints exercised against the skeleton and a test kernel |
| **Contract** | Interface behavior | ms | PSR-7 messages through the php-http integration suite (`tests/Contract/Psr7/`), PSR-16 `SimpleCacheContractTestCase`, focused PSR-3, PSR-11, PSR-14, PSR-17 and PSR-20 tests, and checks for experimental API annotations |

Directory layout mirrors the source tree:

```text
tests/
├── Unit/
├── Integration/
├── Functional/
├── Contract/
├── Security/          # see §3
├── Fixtures/          # factories, sample payloads (no real PII)
└── bootstrap.php
```

Functional tests run the sample application in `skeleton/spider-app/` under PHP's built-in server. The library's own autoloader serves it through a temporary `vendor/autoload.php` shim, so the framework test run never needs a separate install of the skeleton. CI also creates a project from the skeleton against the checkout (`.github/scripts/check-skeleton.sh`) and checks that a consumer install of the library contains no application code (`.github/scripts/check-consumer.sh`).

## 3. Security test suite

Security tests live under `tests/Security/` and run as a named suite that CI **MUST** gate on. Every category below is required.

### 3.1 Coverage of the threat model

The security suite covers specific risks in authentication, authorization, input handling, sessions, tokens, logging and resource limits. It is not a complete STRIDE or ASVS assessment. Negative tests (requests that must fail) are first-class citizens.

### 3.2 Injection & output encoding

- **SQL:** parameterized values are bound (not interpolated); identifier allow-listing rejects hostile column/table/order input (ref. F-06).
- **XSS / output encoding:** `View` escapes all view data by default (`tests/Security/TemplateEscapingTest.php`); the Markdown inline parser's URL allow-list rejects `javascript:` / hostile `data:` and keeps output safe.
- **Path traversal:** `SafePath` rejects `..`, encoded traversal, and null bytes; resolved paths stay inside the base.
- **Header injection / open redirect:** no CRLF injection into headers. `AbstractController::redirect()` does not validate its target, so it must never receive user input.
- **Deserialization:** queue payload decoding has dedicated regression tests; untrusted HTTP input is not passed to `unserialize()`.

### 3.3 Authentication, authorization, session, token

- Deny-by-default: an unauthenticated request to a protected route is refused.
- **Object-level authorization (BOLA/IDOR):** ownership policy tests reject access to another user's resource.
- **Function-level authorization:** gate and role-policy tests reject unauthorized actions.
- Session: ID rotates on privilege change; idle and absolute timeouts enforced; fixation prevented.
- Token: expiry and revocation honoured; hashed at rest; a `none`-alg JWT is rejected; secret comparison is constant-time (behavioural test).

### 3.4 Input validation, CORS, rate limiting, headers, error hygiene

- Invalid or oversized bodies are rejected; JSON depth and size limits are tested.
- CORS: only allow-listed origins pass; `*` is never combined with credentials; preflight is correct.
- Rate limiting: the limit returns `429` with `Retry-After`; auth endpoints lock out on repeated failure.
- Security headers present and correct (CSP nonce, HSTS, `X-Content-Type-Options`, etc.).
- **Error hygiene:** responses never contain stack traces, SQL, or secrets; API errors conform to RFC 7807.

### 3.5 Cryptography & secret handling

- Tokens/nonces/salts come from a CSPRNG.
- Secrets and PII never appear in logs (assert against captured log output; see `tests/Security/LogSafetyTest.php`).
- Configuration secrets are absent from serialized error output.

### 3.6 Security regression suite

Fixed security behavior has regression tests in `tests/Security/` or the owning unit, integration and functional suites. Test names describe the behavior they protect.

### 3.7 Security verification

Use the security specification [R2] to identify cases for regression tests.

Parser and resource-limit regression cases are covered by the existing unit and security suites. Broader property testing and fuzzing are planned for 1.x.

## 4. Determinism & isolation

Testability is a design requirement, not an afterthought.

- **Clock:** time-dependent tests use PSR-20 `FixedClock` and `MutableClock` fixtures.
- **Randomness:** cryptographic tests assert behavior without depending on specific random bytes.
- **Filesystem:** tests write only to a per-test temp directory, cleaned in `tearDown`.
- **Database:** integration tests get their database from `Tests\Fixtures\Database\TestDatabase::create()`. It returns a fresh SQLite `:memory:` database, or, when `SPIDER_TEST_MYSQL_HOST` is set, the production MySQL driver on a schema whose tables are dropped before each test. Tests that create tables use `TestDatabase::autoIncrementPrimaryKey()` for portable DDL and call `TestDatabase::release()` in `tearDown()` to roll back a transaction a failed test left open.
- **Order:** PHPUnit runs tests in random order; session tests that need process isolation declare it explicitly.

## 5. Conventions

- Test class mirrors the subject: `Spider\Routing\Router` → `Tests\Unit\Routing\RouterTest`.
- Method names describe the expected behavior; structure tests around setup, action and observable assertion.
- One behaviour per test; assert the contract, not internal calls.
- Use **data providers** for combinatorial cases instead of copy-pasted tests.
- Prefer **fakes** over mocks for value; use mocks only to assert interactions that matter.
- Fixtures are built by factories/builders under `tests/Fixtures/`; **no real PII** in test data.

## 6. Tooling & configuration

- **Runner:** PHPUnit 10.x. **Coverage driver:** PCOV in CI (fast), Xdebug locally when debugging.
- Suites are declared so they can run independently (`--testsuite security`).

The suite definitions, random execution order and failure settings live in [phpunit.xml](../phpunit.xml).

## 7. Coverage & quality gates

| Metric | Tool | Threshold |
|---|---|---|
| Line coverage in `Spider/` | PHPUnit and PCOV | At least 80% |
| Risky tests, warnings and deprecations | PHPUnit | Zero |

CI measures coverage on Ubuntu with PHP 8.3. The Clover report counts executable
lines as statements and includes uncovered source files. The security suite
runs separately. Code executed in the PHP built-in server child process is not
measured by the parent process's coverage driver. A controlled test proves that
80.00% passes and 79.99% fails. To check the same limit locally with a coverage driver enabled:

```bash
vendor/bin/phpunit --exclude-testsuite security --coverage-clover coverage.xml
php scripts/check_coverage.php 80 < coverage.xml
```

## 8. CI integration

- CI runs on pull requests and pushes to `main`. GitHub requires the nine PHP matrix jobs, the two MySQL jobs, gitleaks and Semgrep (13 checks) before merging to `main`.
- The MySQL jobs (`MySQL 8.0 / PHP 8.3` and `MySQL 8.4 / PHP 8.3`) run unit, integration, functional and contract tests with `--exclude-testsuite security`, then run the security suite separately. They use a MySQL service container through the production driver. MySQL-only tests skip themselves in the other jobs.
- The matrix runs PHP 8.3, 8.4 and 8.5 on Ubuntu, macOS and Windows. Each job validates the Composer manifest, installs from the lock file, audits dependencies, checks style, runs PHPStan and executes PHPUnit, including the functional and security suites in separate commands. PHPUnit executes tests in random order.
- The Ubuntu PHP 8.3 job enforces 80% line coverage, publishes Clover and CycloneDX reports, and tests clean consumer installs at both ends of the supported dependency ranges.
- The daily dependency audit checks the committed lock file and fresh consumer dependency resolutions. Its JSON report is available in GitHub Actions. Semgrep publishes its SARIF report in CI.
- Use the manual CI run to verify a candidate commit and its artifacts before tagging.

### Running the suite against MySQL locally

Start a throwaway server in a temporary data directory, create the schema, and
export the connection variables:

```bash
mysqld --no-defaults --initialize-insecure --datadir=/tmp/spider-mysql
mysqld --no-defaults --datadir=/tmp/spider-mysql --port=33061 --bind-address=127.0.0.1 \
  --socket=/tmp/spider-mysql.sock --mysqlx=OFF --skip-log-bin &
mysql --no-defaults -uroot -h127.0.0.1 -P33061 -e 'CREATE DATABASE spider_test'
export SPIDER_TEST_MYSQL_HOST=127.0.0.1 SPIDER_TEST_MYSQL_PORT=33061 \
  SPIDER_TEST_MYSQL_USER=root SPIDER_TEST_MYSQL_PASSWORD= SPIDER_TEST_MYSQL_DATABASE=spider_test
vendor/bin/phpunit --exclude-testsuite security && vendor/bin/phpunit --testsuite security
```

The suite drops every table in that schema, so never point it at a database
that holds data you need.

The connection option tests in `tests/Integration/Database/MySQL/ConnectionOptionsTest.php`
also cover TLS and Unix sockets when two more variables are set. On its first
start the server writes a self-signed `ca.pem` into its data directory:

```bash
export SPIDER_TEST_MYSQL_SSL_CA=/tmp/spider-mysql/ca.pem SPIDER_TEST_MYSQL_SOCKET=/tmp/spider-mysql.sock
```

CI sets both in the MySQL 8.0 and 8.4 jobs: it copies `ca.pem` out of the
service container and shares the server's socket directory with the runner.

### Concurrency of security counters

`tests/Integration/Concurrency/SecurityCounterConcurrencyTest.php` starts 40
separate PHP processes (`tests/Fixtures/Concurrency/counter_worker.php`) that
hit the database rate limiter, the login throttle store and refresh-token
rotation at the same moment. It asserts that a limit of 10 allows exactly 10
of 200 hits, that every parallel failed login is counted, and that a refresh
token rotates once. It runs only against MySQL, so it executes in the MySQL CI
jobs and locally with the `SPIDER_TEST_MYSQL_*` variables above, and is skipped
elsewhere. Single-connection interleavings of the same races run on SQLite in
`tests/Security/ConcurrentCounterTest.php`.

## 9. Procedure & workflow

- **Behaviour change ⇒ tests.** No feature or fix merges without accompanying tests.
- **Bug fix ⇒ regression test first.** Reproduce the bug with a failing test, then fix (red → green).
- **Security fix ⇒ entry in the regression suite** ([§3.6](#36-security-regression-suite)).
- **Public API change ⇒ contract review.** Keep tests and reference docs aligned with the API shipped in 1.0.
- **Flaky-test policy:** a flaky test is quarantined immediately and either fixed or deleted within one cycle — never ignored.

## 10. What to test per component

| Component | Representative tests |
|---|---|
| `Router` / `Route` | immutable route definitions, independent `RouteMatch` parameters, method enums, HEAD and OPTIONS, v3 cache round trips |
| `Container` | lazy resolution, shared vs non-shared, PSR-11 not-found exception, no state leakage |
| `Query` builder | value binding, identifier allow-list and SQL shape per method |
| `SafePath` | traversal, encoded traversal, null byte, symlink escape |
| Middleware pipeline | order, short-circuit, error propagation to `ErrorMiddleware` |
| `CsrfMiddleware` | token required/rejected, exempt paths |
| `SecurityHeadersMiddleware` | headers present, CSP nonce injected |
| Config parsers | ini/json parsing, unsupported format error, precedence/merge |
| Markdown | block/inline rendering, URL allow-list (XSS), table detection |
| Auth / tokens | deny-by-default, ownership policies, session lifecycle, token expiry/revocation |
| API layer | validation `422`, RFC 7807 errors, CORS, rate limiting `429` |

## Definition of Done

- [ ] New/changed behaviour is covered by tests at the appropriate layer.
- [ ] Bug/security fix has a named regression test.
- [ ] The security suite passes.
- [ ] Coverage meets the 80% limit. PHPUnit reports zero risky tests, warnings and deprecations.
- [ ] Tests use controlled clocks where needed, temporary filesystem paths and a fresh database or cleared MySQL schema per test.
- [ ] CI matrix green across supported PHP versions.

## Planned for 1.x

Mutation testing, broader property-based and fuzz testing, a complete STRIDE-to-test traceability review, and automated execution of documentation snippets are future work. They are not CI gates for 1.0.

## References

- [R2]: ./security-and-api-spec.md "Security & REST API specification (ASVS, threat model, phases)"
- [R3]: ./plugin-architecture.md "Plugin system architecture RFC (contract tests)"
