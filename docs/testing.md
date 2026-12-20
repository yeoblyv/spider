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
- [Open decisions](#open-decisions)
- [References](#references)

---

## 1. Goals & principles

- **Tests are the specification.** Behaviour — including security behaviour — is defined by tests, not by prose alone.
- **Fast, deterministic, isolated.** No network, no real filesystem outside a temp dir, no shared global state, no wall-clock or real randomness. A test that is flaky is a bug.
- **Test the contract, not the implementation.** Assert observable behaviour so tests survive refactoring.
- **Cover error paths.** The unhappy path (exceptions, denials, invalid input) is tested at least as thoroughly as the happy path.
- **Check behavior with assertions.** Coverage shows which lines the suites exercise ([§7](#7-coverage--quality-gates)).

## 2. Test taxonomy

A layered pyramid: many fast unit tests, fewer integration tests, a thin layer of full-stack tests.

| Layer | Scope | Speed | Notes |
|---|---|---|---|
| **Unit** | One class in isolation, collaborators faked | ms | Router, Container, Query builder, `SafePath`, `PathPattern`, config/Markdown parsers, value objects |
| **Integration** | Several components together | tens of ms | Middleware pipeline, container wiring, config loading, DB layer against SQLite `:memory:` locally and MySQL 8.0 and 8.4 in CI |
| **Functional (HTTP)** | Full request → kernel → response | tens of ms | Route → controller → response; API endpoints via a test kernel harness |
| **Contract** | Interface conformance | ms | PSR-7 messages through the php-http PSR-7 integration suite (`tests/Contract/Psr7/`, run without network access), PSR-17 factories, and PSR-3, PSR-11, PSR-14, PSR-16 and PSR-20 conformance; the closed list of `@experimental` classes |
| **End-to-end** | Reference app smoke path | seconds | A minimal boot-and-request check per release |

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

Each STRIDE category from the security spec is exercised by at least one abuse-case test. Negative tests (attacks that MUST fail) are first-class citizens.

### 3.2 Injection & output encoding

- **SQL:** parameterized values are bound (not interpolated); identifier allow-listing rejects hostile column/table/order input (ref. F-06).
- **XSS / output encoding:** `View` escapes all view data by default (`tests/Security/TemplateEscapingTest.php`); the Markdown inline parser's URL allow-list rejects `javascript:` / hostile `data:` and keeps output safe.
- **Path traversal:** `SafePath` rejects `..`, encoded traversal, and null bytes; resolved paths stay inside the base.
- **Header injection / open redirect:** no CRLF injection into headers. `AbstractController::redirect()` does not validate its target, so it must never receive user input.
- **Deserialization:** untrusted input is never `unserialize()`d.

### 3.3 Authentication, authorization, session, token

- Deny-by-default: an unauthenticated request to a protected route is refused.
- **Object-level authorization (BOLA/IDOR):** user A cannot read or mutate user B's resource by ID.
- **Function-level (BFLA):** a non-privileged role cannot reach privileged endpoints.
- Session: ID rotates on privilege change; idle and absolute timeouts enforced; fixation prevented.
- Token: expiry and revocation honoured; hashed at rest; a `none`-alg JWT is rejected; secret comparison is constant-time (behavioural test).

### 3.4 Input validation, CORS, rate limiting, headers, error hygiene

- Invalid or oversized bodies return `422`/`413`; JSON depth/size limits enforced; mass-assignment guards hold.
- CORS: only allow-listed origins pass; `*` is never combined with credentials; preflight is correct.
- Rate limiting: the limit returns `429` with `Retry-After`; auth endpoints lock out on repeated failure.
- Security headers present and correct (CSP nonce, HSTS, `X-Content-Type-Options`, etc.).
- **Error hygiene:** responses never contain stack traces, SQL, or secrets; API errors conform to RFC 7807.

### 3.5 Cryptography & secret handling

- Tokens/nonces/salts come from a CSPRNG.
- Secrets and PII never appear in logs (assert against captured log output; see `tests/Security/LogSafetyTest.php`).
- Configuration secrets are absent from serialized error output.

### 3.6 Security regression suite

Every fixed vulnerability gets a permanent regression test, named for its origin, so the hole cannot silently reopen.

- Audit findings: one test per fixed item (`test_f02_secrets_absent_from_repo_config`, `test_f08_static_server_never_executes_uploaded_php`, …).
- Future CVEs: `test_cve_YYYY_NNNN_*`.

### 3.7 Security verification

Use the security specification [R2] to identify cases for regression tests.

### 3.8 Fuzzing & property-based tests

- Property-based tests (generative inputs) for parsers: router pattern compilation, Markdown, config, JSON.
- **ReDoS:** every regex on the request path is tested against catastrophic-backtracking inputs under a time budget.
- Fuzzing may run outside PHPUnit (dedicated harness) but its corpus and crashes feed regression tests.

## 4. Determinism & isolation

Testability is a design requirement, not an afterthought.

- **Clock:** time-dependent code (sessions, token expiry, cache TTL) depends on an injectable `Clock`; tests use a fixed clock.
- **Randomness:** token/nonce generation depends on an injectable random source; tests use a seeded fake to get reproducible values.
- **Filesystem:** tests write only to a per-test temp directory, cleaned in `tearDown`.
- **Database:** integration tests get their database from `Tests\Fixtures\Database\TestDatabase::create()`. It returns a fresh SQLite `:memory:` database, or, when `SPIDER_TEST_MYSQL_HOST` is set, the production MySQL driver on a schema whose tables are dropped before each test. Tests that create tables use `TestDatabase::autoIncrementPrimaryKey()` for portable DDL and call `TestDatabase::release()` in `tearDown()` to roll back a transaction a failed test left open.
- **No global state:** the removal of static facades and `$GLOBALS` (security spec [R2]) is what makes parallel, isolated tests possible.

## 5. Conventions

- Test class mirrors the subject: `Spider\Routing\Router` → `Tests\Unit\Routing\RouterTest`.
- Method naming: `test_it_<expected_behaviour>()`; structure Arrange–Act–Assert with blank-line separation.
- One behaviour per test; assert the contract, not internal calls.
- Use **data providers** for combinatorial cases instead of copy-pasted tests.
- Prefer **fakes** over mocks for value; use mocks only to assert interactions that matter.
- Fixtures are built by factories/builders under `tests/Fixtures/`; **no real PII** in test data.

```php
final class RouterTest extends TestCase
{
    /** @dataProvider methodMismatchCases */
    public function test_it_reports_allowed_methods_on_method_mismatch(string $method): void
    {
        $router = new Router($this->routes(['GET', 'POST']));

        self::assertNull($router->match($method, '/users'));
        self::assertSame(['GET', 'POST'], $router->getAllowedMethods('/users'));
    }

    public static function methodMismatchCases(): iterable
    {
        yield 'PUT'    => ['PUT'];
        yield 'DELETE' => ['DELETE'];
    }
}
```

## 6. Tooling & configuration

- **Runner:** PHPUnit 10.x. **Coverage driver:** PCOV in CI (fast), Xdebug locally when debugging.
- Suites are declared so they can run independently (`--testsuite security`).

```xml title="phpunit.xml"
<?xml version="1.0"?>
<phpunit bootstrap="tests/bootstrap.php" colors="true" failOnWarning="true" failOnRisky="true">
  <testsuites>
    <testsuite name="unit"><directory>tests/Unit</directory></testsuite>
    <testsuite name="integration"><directory>tests/Integration</directory></testsuite>
    <testsuite name="functional"><directory>tests/Functional</directory></testsuite>
    <testsuite name="contract"><directory>tests/Contract</directory></testsuite>
    <testsuite name="security"><directory>tests/Security</directory></testsuite>
  </testsuites>
  <source><include><directory>Spider</directory></include></source>
</phpunit>
```

## 7. Coverage & quality gates

| Metric | Tool | Threshold |
|---|---|---|
| Line coverage in `Spider/` | PHPUnit and PCOV | At least 80% |
| Risky tests, warnings and deprecations | PHPUnit | Zero |

CI measures coverage on Ubuntu with PHP 8.3. The Clover report counts executable
lines as statements and includes uncovered source files. The security suite
runs separately. To check the same limit locally with a coverage driver enabled:

```bash
vendor/bin/phpunit --exclude-testsuite security --coverage-clover coverage.xml
php scripts/check_coverage.php 80 < coverage.xml
```

## 8. CI integration

- CI runs on pull requests and pushes to `main`. GitHub requires the nine PHP matrix jobs, the two MySQL jobs, gitleaks and Semgrep (13 checks) before merging to `main`.
- The MySQL jobs (`MySQL 8.0 / PHP 8.3` and `MySQL 8.4 / PHP 8.3`) run the whole suite, including the security suite, against a MySQL service container through the production MySQL driver. MySQL-only tests skip themselves in the other jobs.
- The matrix runs PHP 8.3, 8.4 and 8.5 on Ubuntu, macOS and Windows. Each job validates the Composer manifest, installs from the lock file, audits dependencies, checks style, runs PHPStan and executes PHPUnit, including the security suite.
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
- **Public API change ⇒ backward-compatibility test** guarding SemVer; a breaking change requires a major-version note.
- **Documentation examples are tested.** Runnable snippets from the docs are executed in CI so examples never rot.
- **Flaky-test policy:** a flaky test is quarantined immediately and either fixed or deleted within one cycle — never ignored.

## 10. What to test per component

| Component | Representative tests |
|---|---|
| `Router` / `Route` | pattern compilation, param extraction, method mismatch → allowed methods, ReDoS inputs |
| `Container` | lazy resolution, shared vs non-shared, PSR-11 not-found exception, no state leakage |
| `Query` builder | value binding, identifier allow-list, mass-assignment guard, SQL shape per method |
| `SafePath` | traversal, encoded traversal, null byte, symlink escape |
| Middleware pipeline | order, short-circuit, error propagation to `ErrorMiddleware` |
| `CsrfMiddleware` | token required/rejected, exempt paths |
| `SecurityHeadersMiddleware` | headers present, CSP nonce injected |
| Config parsers | ini/json parsing, unsupported format error, precedence/merge |
| Markdown | block/inline rendering, URL allow-list (XSS), table detection |
| Auth / tokens | deny-by-default, BOLA/BFLA, session lifecycle, token expiry/revocation |
| API layer | validation `422`, RFC 7807 errors, CORS, rate limiting `429` |

## Definition of Done

- [ ] New/changed behaviour is covered by tests at the appropriate layer.
- [ ] Bug/security fix has a named regression test.
- [ ] The security suite passes.
- [ ] Coverage meets the 80% limit. PHPUnit reports zero risky tests, warnings and deprecations.
- [ ] Tests are deterministic and isolated (injected clock/RNG, temp FS, a fresh database per test).
- [ ] CI matrix green across supported PHP versions.

## Open decisions

- **DB engine for integration tests.** Decided: SQLite `:memory:` by default; MySQL 8.0 and 8.4 in two required CI jobs.
- **Fuzzing tool.** In-house generator vs a dedicated PHP fuzzer. *Default:* property-based tests now, dedicated fuzzer in phase S5 of the security spec [R2].

## References

- [R2]: ./security-and-api-spec.md "Security & REST API specification (ASVS, threat model, phases)"
- [R3]: ./plugin-architecture.md "Plugin system architecture RFC (contract tests)"
