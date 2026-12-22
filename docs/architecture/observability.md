---
id: architecture.observability
title: Observability
slug: /architecture/observability
category: Architecture
since: 1.0.0
status: draft
---

[Docs](../README.md) / [Architecture](./README.md) / **Observability**

# Observability

![status](https://img.shields.io/badge/status-draft-9e9e9e)
![since](https://img.shields.io/badge/since-1.0.0-5b4fe0)

Four independent seams, each answering a different question: `Tracer` (is this one request slow, and where), `MetricsInterface` (is the system healthy in aggregate, over time), `HealthController` (can this process take traffic right now), `AlertNotifierInterface` (does a human need to know about this specific event). None of them depend on the OpenTelemetry SDK or a specific backend — each is a small interface an application wires to whatever it actually runs.

## On this page

- [Overview](#overview)
- [Tracing without the OTel SDK](#tracing-without-the-otel-sdk)
- [Metrics](#metrics)
- [Health vs. readiness](#health-vs-readiness)
- [Alerting vs. error reporting](#alerting-vs-error-reporting)
- [Log files](#log-files)
- [Audit log](#audit-log)
- [API](#api)
- [See also](#see-also)
- [References](#references)

---

## Overview

```text
request ──> CorrelationIdMiddleware ──> TracingMiddleware ──> ... ──> response
                    │                         │
              X-Request-Id             root Span (started/ended
              (own or upstream's)        around the whole request)
                                                │
                                        SpanExporterInterface
                                         ├─ LogSpanExporter (default)
                                         └─ OtlpHttpSpanExporter (real collector)
```

Tracing and metrics are [experimental](./stability.md). The front controller adds `TracingMiddleware` only when `OTEL_EXPORTER_OTLP_ENDPOINT` is set, so by default no request is traced.

`TracingMiddleware` and `CorrelationIdMiddleware` both run early in the pipeline (see [Kernel][R1]) so every later middleware and the application code itself can read the request's trace/correlation ID; `RequestLogMiddleware` and the root span carry the same ID, so one request is traceable across logs and traces by that one value. Audit entries do not include it automatically; a caller that wants it there puts it in the event's context.

## Tracing without the OTel SDK

`TraceContext` generates and parses a real [W3C Trace Context](https://www.w3.org/TR/trace-context/) `traceparent` header directly — the same wire format OpenTelemetry itself uses — rather than depending on the OpenTelemetry SDK, whose weight (many sub-packages, protobuf/gRPC for its exporters) isn't worth pulling in for what's fundamentally header parsing and JSON serialization:

```php
$context = TraceContext::parse($request->getHeaderLine('traceparent')) ?? TraceContext::generate();
$span = $tracer->startSpan('GET /api/v1/users', $context);
// ...
$tracer->endSpan($span); // always runs, even on exception — see TracingMiddleware
```

An incoming `traceparent` from a trusted proxy (`TRUSTED_PROXIES`) is continued, so a request already traced upstream stays part of the same trace; an absent or malformed one, or one sent by a client directly, starts a fresh trace. `CorrelationIdMiddleware` treats an incoming `X-Request-Id` the same way: it is kept only from a trusted proxy, so a client cannot choose the id written to the logs. `Tracer::endSpan()` hands the finished `Span` to a `SpanExporterInterface`: `LogSpanExporter` (the default) writes it to the application log, `OtlpHttpSpanExporter` POSTs the real OTLP/HTTP JSON format to a collector endpoint (`OTEL_EXPORTER_OTLP_ENDPOINT`), built by hand from the public OTLP spec. Both are designed to never throw — a broken trace pipeline must never be the reason a request fails.

## Metrics

`MetricsInterface` is deliberately minimal: `increment()`/`gauge()`/`observe()` record a sample, `samples()` returns everything recorded for an exporter to render. `InMemoryMetrics` — the only implementation shipped — is process-scoped: under PHP-FPM's shared-nothing model (ADR-0001) it only ever reflects the *current* request, since nothing persists between them. It exists as the interface's reference implementation and for tests, not as something a production deployment scrapes directly.

```php
$metrics->increment('http_requests_total', labels: ['method' => 'GET', 'status' => '200']);
echo (new PrometheusExporter())->export($metrics); // -> Prometheus text exposition format
```

A deployment that needs real cross-request aggregation implements `MetricsInterface` against a shared store (APCu on one host, Redis across many — neither ships here, since neither is a guaranteed-available extension) and gets `PrometheusExporter` for free, since it only depends on the interface.

## Health vs. readiness

`HealthController` exposes the split an orchestrator actually needs, at `/api/v1/health` and `/api/v1/ready`:

| | Checks | Purpose |
|---|---|---|
| **Liveness** (`/health`) | Nothing external | "Is the process up and running the pipeline at all." A database outage must never fail this — killing an otherwise-healthy process over a dependency it can't restart just makes the outage worse. |
| **Readiness** (`/ready`) | The database (`SELECT 1`) | "Is the process up *and* able to serve real traffic." `503` when a critical dependency is unreachable, so a load balancer stops routing to this instance until it recovers. |

`RateLimitMiddleware` explicitly excepts `/api/v1/health` and `/api/v1/ready` from its own limits (mirroring how `FrameMiddleware`/`CsrfMiddleware` except certain paths) — a health check that gets rate-limited during exactly the load spike an orchestrator is trying to detect defeats its own purpose. Readiness has a second reason: the rate limiter is database-backed, so with the database down it would fail first and turn the probe's documented `503` into a `500`.

## Alerting vs. error reporting

Two interfaces exist side by side for a reason: `ErrorReporterInterface` is for an unexpected, unhandled exception (the kind an external tracker like Sentry pages someone for); `AlertNotifierInterface` is for an event that's working *exactly as designed* but still needs a human's attention — refresh-token reuse, a login lockout. `ErrorMiddleware`/`ApiErrorMiddleware` forward to the former, excluding expected conditions (`HttpException`, `ValidationException`, and the security exceptions `AuthenticationException`, `TokenException` and `AuthorizationException`); `TokenService` and `Throttler` call the latter directly at the exact point they detect the condition:

```php
$this->alerts->alert(
    "Refresh token reuse detected for family \"{$family}\"",
    AlertSeverity::Critical,
    ['subject_id' => $subjectId, 'family' => $family] // internal ids only
);
```

Alerts leave the system for chat and paging, so their titles and context carry no login ids, IP addresses, secrets or token plaintext, only internal ids such as the token family and the subject id above. The throttle lockout alert reads `Login throttle lockout` with the kind of key (`id` or `ip`) and the attempt count, never the key itself. `WebhookAlertNotifier` also escapes `&`, `<` and `>` in the text and context, so input such as `<!channel>` cannot become a chat mention or link.

`NullAlertNotifier` is the default (both `TokenService` and `Throttler` accept `?AlertNotifierInterface = null` and fall back to it) — alerting is opt-in, not a hard dependency every deployment must configure. `WebhookAlertNotifier` is the one real implementation shipped: it POSTs a Slack-compatible payload over PHP's own stream wrapper, no vendor SDK.

## Log files

`FileLogger` writes one file per channel and day, `<channel>-YYYY-MM-DD.log`. Each entry is one line:

```text
[2026-12-20 10:15:02] prod.spider.ERROR: Unhandled exception: Division by zero {"msg":"Division by zero"}
  exception: DivisionByZeroError(0) at /srv/app/Private/App/Controllers/ReportController.php:41
  #0 /srv/app/vendor/yeoblyv/spider/Spider/Routing/Dispatcher.php(88): App\Controllers\ReportController->show()
  #1 {main}
```

- **Exceptions.** When the context holds `exception` (a `Throwable`, or the `type`/`code`/`file`/`line`/`trace` array that `ErrorMiddleware`, `ApiErrorMiddleware` and `LogErrorReporter` pass), its class, code, message, location and trace follow as continuation lines indented by two spaces, with up to five previous exceptions as `previous:` lines.
- **One entry, one line.** Line breaks and other control characters in the message are written as `\n`, `\r` and `\xNN`, and every continuation line starts with two spaces, so logged input can never start a line that looks like an entry of its own.
- **Redaction.** Context values whose key contains `password`, `passwd`, `secret`, `token`, `authorization`, `cookie`, `api_key`, `apikey`, `pepper`, `private_key` or `credential` (any case, at any depth) are written as `[redacted]`. Parameters that carry secrets (passwords, tokens, keys) are marked `#[\SensitiveParameter]`, so they show as `Object(SensitiveParameterValue)` in traces even when `zend.exception_ignore_args` is off.
- **SQL.** The MySQL connection logs the statement text and the number of bound values, never the values. A driver error is logged with everything between its first and last single quote replaced by `'?'`, because messages such as `Duplicate entry '...'` echo the value.
- **Permissions.** New files are created `0660` and a directory the logger creates `0770`, so the web server and the CLI user can share a group without the logs being world-readable. Both modes are constructor options.
- **When writing fails.** If the file cannot be opened or written, the entry goes to PHP's `error_log()` (the FPM log, or STDERR on the CLI) and the first failure is announced there once; `log()` never throws for an I/O problem.
- **Levels.** The minimum level is case-insensitive and accepts `warn`, `err`, `crit` and `emerg`; an unknown level is rejected when the logger is built.

## Audit log

Security events go to their own file, `<env>.audit-YYYY-MM-DD.log` next to the application log, written by `Psr3AuditLogger` through a dedicated `FileLogger` at INFO. `LOG_LEVEL` does not apply to it, so a production threshold of `warning` never drops an audit entry. Each line holds one JSON object:

```json
{"action":"auth.login.failed","actor_id":null,"resource":"session","context":{"reason":"invalid_credentials","client_ip":"203.0.113.7"},"timestamp":"2026-12-20T10:00:00+00:00"}
```

- `actor_id` is the identity's id, or `null` when there is none (an unknown login, a system action).
- `timestamp` is UTC, taken from the application clock.
- Objects in the context are written as their class name, never their contents.
- The audit log is the place for the client IP address; alerts never carry it.

| Action | Emitted by | Actor | Context |
|---|---|---|---|
| `auth.login.succeeded` | `SessionGuard::attempt()` | the identity | `client_ip` |
| `auth.login.failed` | `SessionGuard::attempt()` | the identity when the login exists, otherwise null | `reason` (`invalid_credentials`, `throttled`), `client_ip` |
| `auth.logout` | `SessionGuard::logout()`, session expiry | the identity | `reason` (`requested`, `expired`), `client_ip` |
| `token.issued` | `TokenService::issue()`, once per token by `issuePair()` | the subject | `kind`, `scopes`, `family` |
| `token.revoked`, `token.family_revoked` | `TokenService::revoke()`, `revokeFamily()` | null | none |
| `token.subject_revoked` | `TokenService::revokeAllFor()` | the subject | `count` |
| `token.rotated` | `TokenService::rotate()`, for the new refresh token | null | `replaces`, `access_id` (the new access token), `subject_id`, `family` |
| `token.reuse_detected` | `TokenService::rotate()` | null | `subject_id`, `family` |
| `authz.denied` | `Gate::authorize()` | the identity | `action` |

The submitted login id, passwords, token plaintext and token hashes are never recorded. Retention, rotation and access control of the audit files are the operator's responsibility: keep them for as long as your policy requires and readable only by the people who investigate incidents.

## API

- [`Tracer`](../api/tracer.md) / [`TraceContext`](../api/tracecontext.md)
- [`MetricsInterface`](../api/metricsinterface.md) / [`PrometheusExporter`](../api/prometheusexporter.md)
- [`HealthController`](../api/healthcontroller.md)
- [`AlertNotifierInterface`](../api/alertnotifierinterface.md) / [`WebhookAlertNotifier`](../api/webhookalertnotifier.md)

## See also

- [Kernel](./kernel.md)
- [Security & Auth](./auth.md)

## References

- [R1]: ./kernel.md#pipeline-assembly-and-ordering "Kernel — Pipeline assembly and ordering"

## Changelog

- `1.0.0` — Initial version.

[Changelog]: ../../CHANGELOG.md
