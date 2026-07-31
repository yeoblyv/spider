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
![coverage](https://img.shields.io/badge/core%20coverage-%E2%89%A570%25-2ea44f)
![security](https://img.shields.io/badge/security%20tests-required-b91c1c)

This document defines how Spider is tested: the layers of the test suite, the mandatory security test set, the conventions every test follows, and the CI gates a change must clear. Tests are treated as an executable specification — including for security, where OWASP ASVS controls are encoded as tests. Requirements use RFC 2119 keywords (**MUST**, **SHOULD**, **MAY**).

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
- **Coverage is a floor, not a goal.** High coverage with weak assertions is worthless; mutation testing measures real strength ([§7](#7-coverage--quality-gates)).

## 2. Test taxonomy

A layered pyramid: many fast unit tests, fewer integration tests, a thin layer of full-stack tests.

| Layer | Scope | Speed | Notes |
|---|---|---|---|
| **Unit** | One class in isolation, collaborators faked | ms | Router, Container, Query builder, `SafePath`, `PathPattern`, config/Markdown parsers, value objects |
| **Integration** | Several components together | tens of ms | Middleware pipeline, container wiring, config loading, DB layer against SQLite `:memory:` (and MySQL in the matrix) |
| **Functional (HTTP)** | Full request → kernel → response | tens of ms | Route → controller → response; API endpoints via a test kernel harness |
| **Contract** | Interface conformance | ms | PSR-11/PSR-3 compliance, plugin `PluginInterface`, API schema (OpenAPI) |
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

## 3. Security test suite

Security tests live under `tests/Security/` and run as a named suite that CI **MUST** gate on. Every category below is required.

### 3.1 Coverage of the threat model

Each STRIDE category from the security spec is exercised by at least one abuse-case test. Negative tests (attacks that MUST fail) are first-class citizens.

### 3.2 Injection & output encoding

- **SQL:** parameterized values are bound (not interpolated); identifier allow-listing rejects hostile column/table/order input (ref. F-06).
- **XSS / output encoding:** `View` escapes by default; the Markdown inline parser's URL allow-list rejects `javascript:` / hostile `data:` and keeps output safe.
- **Path traversal:** `SafePath` rejects `..`, encoded traversal, and null bytes; resolved paths stay inside the base.
- **Header injection / open redirect:** redirect targets are validated; no CRLF injection into headers.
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
- Secrets and PII never appear in logs (assert against captured log output — closes F-03).
- Configuration secrets are absent from serialized error output.

### 3.6 Security regression suite

Every fixed vulnerability gets a permanent regression test, named for its origin, so the hole cannot silently reopen.

- Audit findings: one test per fixed item (`test_f02_secrets_absent_from_repo_config`, `test_f08_static_server_never_executes_uploaded_php`, …).
- Future CVEs: `test_cve_YYYY_NNNN_*`.

### 3.7 ASVS-as-tests

Each in-scope OWASP ASVS control maps to one or more tests. A coverage report lists controls → tests so gaps are visible. This is the measurable definition of "verified against ASVS" from the security spec [R2].

### 3.8 Fuzzing & property-based tests

- Property-based tests (generative inputs) for parsers: router pattern compilation, Markdown, config, JSON.
- **ReDoS:** every regex on the request path is tested against catastrophic-backtracking inputs under a time budget.
- Fuzzing may run outside PHPUnit (dedicated harness) but its corpus and crashes feed regression tests.

## 4. Determinism & isolation

Testability is a design requirement, not an afterthought.

- **Clock:** time-dependent code (sessions, token expiry, cache TTL) depends on an injectable `Clock`; tests use a fixed clock.
- **Randomness:** token/nonce generation depends on an injectable random source; tests use a seeded fake to get reproducible values.
- **Filesystem:** tests write only to a per-test temp directory, cleaned in `tearDown`.
- **Database:** each test runs in a transaction rolled back at teardown; default engine is SQLite `:memory:`.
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
| Line coverage — core (routing, container, query, security) | PHPUnit + PCOV | **≥ 70 %** |
| Branch coverage — security-critical units | PHPUnit | **100 %** |
| Mutation score (MSI) — core | Infection | **≥ 80 %** (target, rising) |
| Risky/warning tests | PHPUnit | **0** (`failOnRisky`, `failOnWarning`) |

Mutation testing is what stops "coverage theatre": Infection mutates the code and fails if tests still pass, proving the assertions actually constrain behaviour.

## 8. CI integration

- Runs on every pull request; **MUST** be green to merge.
- **Two-dimensional matrix: OS × PHP.** Operating systems `ubuntu-latest`, `macos-latest`, `windows-latest`; PHP versions 8.2, 8.3, …. A change is done only when green on every cell — this is how cross-platform support ([AGENTS §2.8](../AGENTS.md#28-cross-platform-portability)) stays real rather than aspirational.
- Ordered gates: lint (php-cs-fixer) → static analysis (PHPStan/Psalm) → unit/integration/functional/contract → **security suite** → coverage threshold → mutation score.
- Coverage and mutation reports published as build artifacts; ASVS-mapping report attached.
- The security suite failure blocks release regardless of other results.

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
- [ ] Security suite passes; relevant ASVS controls mapped to tests.
- [ ] Coverage thresholds and mutation score met; zero risky/warning tests.
- [ ] Tests are deterministic and isolated (injected clock/RNG, temp FS, rolled-back DB).
- [ ] CI matrix green across supported PHP versions.

## Open decisions

- **DB engine for integration tests.** SQLite `:memory:` only (fast) vs SQLite + MySQL matrix (fidelity). *Default:* SQLite by default, MySQL in the CI matrix.
- **Mutation score threshold.** Start at 70 % MSI and ratchet up, or hold 80 % from day one. *Default:* start at 70 %, ratchet each minor release.
- **Fuzzing tool.** In-house generator vs a dedicated PHP fuzzer. *Default:* property-based tests now, dedicated fuzzer in phase S5 of the security spec [R2].

## References

- [R1]: ../AGENTS.md#26-testing "Engineering standard — testing rules"
- [R2]: ./security-and-api-spec.md "Security & REST API specification (ASVS, threat model, phases)"
- [R3]: ./plugin-architecture.md "Plugin system architecture RFC (contract tests)"
