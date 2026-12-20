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

`TracingMiddleware` and `CorrelationIdMiddleware` both run early in the pipeline (see [Kernel][R1]) so every later middleware and the application code itself can read the request's trace/correlation ID; `RequestLogMiddleware`, `Psr3AuditLogger`, and the root span all end up carrying the same ID, so one request is traceable across logs, traces, and the security audit log by that one value.

## Tracing without the OTel SDK

`TraceContext` generates and parses a real [W3C Trace Context](https://www.w3.org/TR/trace-context/) `traceparent` header directly — the same wire format OpenTelemetry itself uses — rather than depending on the OpenTelemetry SDK, whose weight (many sub-packages, protobuf/gRPC for its exporters) isn't worth pulling in for what's fundamentally header parsing and JSON serialization:

```php
$context = TraceContext::parse($request->getHeaderLine('traceparent')) ?? TraceContext::generate();
$span = $tracer->startSpan('GET /api/v1/users', $context);
// ...
$tracer->endSpan($span); // always runs, even on exception — see TracingMiddleware
```

An incoming `traceparent` is continued (so a request already traced upstream stays part of the same trace); an absent or malformed one starts a fresh trace. `Tracer::endSpan()` hands the finished `Span` to a `SpanExporterInterface`: `LogSpanExporter` (the default) writes it to the application log, `OtlpHttpSpanExporter` POSTs the real OTLP/HTTP JSON format to a collector endpoint (`OTEL_EXPORTER_OTLP_ENDPOINT`), built by hand from the public OTLP spec. Both are designed to never throw — a broken trace pipeline must never be the reason a request fails.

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

`RateLimitMiddleware` explicitly excepts `/api/v1/health` from its own limits (mirroring how `FrameMiddleware`/`CsrfMiddleware` except certain paths) — a health check that gets rate-limited during exactly the load spike an orchestrator is trying to detect defeats its own purpose.

## Alerting vs. error reporting

Two interfaces exist side by side for a reason: `ErrorReporterInterface` is for an unexpected, unhandled exception (the kind an external tracker like Sentry pages someone for); `AlertNotifierInterface` is for an event that's working *exactly as designed* but still needs a human's attention — refresh-token reuse, a login lockout. `ErrorMiddleware`/`ApiErrorMiddleware` forward to the former, excluding expected conditions (`HttpException`, `ValidationException`, and the security exceptions `AuthenticationException`, `TokenException` and `AuthorizationException`); `TokenService` and `Throttler` call the latter directly at the exact point they detect the condition:

```php
$this->alerts->alert(
    "Refresh token reuse detected for family \"{$family}\"",
    AlertSeverity::Critical,
    ['subject_id' => $subjectId, 'family' => $family] // never a secret, token plaintext, or raw PII
);
```

`NullAlertNotifier` is the default (both `TokenService` and `Throttler` accept `?AlertNotifierInterface = null` and fall back to it) — alerting is opt-in, not a hard dependency every deployment must configure. `WebhookAlertNotifier` is the one real implementation shipped: it POSTs a Slack-compatible payload over PHP's own stream wrapper, no vendor SDK.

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
