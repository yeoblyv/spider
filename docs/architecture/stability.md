---
id: architecture.stability
title: Stability
slug: /architecture/stability
category: Architecture
since: 1.0.0
status: draft
---

[Docs](../README.md) / [Architecture](./README.md) / **Stability**

# Stability

![status](https://img.shields.io/badge/status-draft-9e9e9e)
![since](https://img.shields.io/badge/since-1.0.0-5b4fe0)
![php](https://img.shields.io/badge/php-%3E%3D8.3-777bb4)

Most of Spider's public API is stable and follows Semantic Versioning. Four groups of modules ship in 1.0 as experimental: the Redis and S3 adapters, tracing and metrics, MFA and passkeys, and the compliance helpers. They are outside the SemVer promise and may change in a 1.x minor release. This page lists every experimental class, the rules that apply to them, and how each integration is switched on; none of them runs in the default deployment.

## On this page

- [Stable and experimental](#stable-and-experimental)
- [Experimental modules](#experimental-modules)
- [Rules](#rules)
- [Switching an integration on](#switching-an-integration-on)
- [Known limitations](#known-limitations)
- [See also](#see-also)

---

## Stable and experimental

**Stable** is the default. A public class, interface, enum or trait under `Spider/` that is not listed below and not marked `@internal` follows the versioning and deprecation policy in `UPGRADING.md`: a breaking change waits for the next major release.

**Experimental** APIs carry an `@experimental` tag in their class doc-comment. The API reference shows `status: experimental` and a notice on their pages, and marks them *(experimental)* in its [index](../api/README.md). They ship with tests, but their design may still change: a 1.x minor release may change or remove them without a deprecation period.

The interfaces the Redis adapters implement are stable: PSR-16 `CacheInterface`, `QueueInterface`, `RateLimiterInterface`, `ThrottleStoreInterface` and PHP's `SessionHandlerInterface`, as are `FilesystemInterface` and its local implementation. Code that depends only on those interfaces is not tied to the experimental implementations behind them.

## Experimental modules

The list is closed: `tests/Contract/ExperimentalApiAnnotationTest.php` fails when a listed class loses its tag or an unlisted class gains one.

### Redis and S3 adapters

| Class | Role |
|---|---|
| [`Spider\Redis\RedisClientInterface`](../api/redisclientinterface.md) | The Redis commands Spider's adapters use |
| [`Spider\Redis\PredisClient`](../api/predisclient.md) | `RedisClientInterface` over predis/predis |
| [`Spider\Cache\RedisCache`](../api/rediscache.md) | PSR-16 cache shared across servers |
| [`Spider\Queue\RedisQueue`](../api/redisqueue.md) | Queue driver on Redis lists and sorted sets |
| [`Spider\Queue\QueueEnvelope`](../api/queueenvelope.md) | A job with its id and attempt count, as `RedisQueue` stores it |
| [`Spider\Queue\DeadLetterEntry`](../api/deadletterentry.md) | A job that exhausted its retries in `RedisQueue` |
| [`Spider\Http\Session\RedisSessionHandler`](../api/redissessionhandler.md) | Session store shared across servers |
| [`Spider\Http\RateLimit\RedisRateLimiter`](../api/redisratelimiter.md) | Rate limiter shared across servers |
| [`Spider\Security\Auth\Throttle\RedisThrottleStore`](../api/redisthrottlestore.md) | Login throttle store shared across servers |
| [`Spider\Filesystem\S3\S3Filesystem`](../api/s3filesystem.md) | `FilesystemInterface` on an S3-compatible object store |
| [`Spider\Filesystem\S3\SigV4Signer`](../api/sigv4signer.md) | AWS Signature Version 4 request signing |
| [`Spider\Filesystem\Http\HttpClientInterface`](../api/httpclientinterface.md) | The HTTP client `S3Filesystem` sends requests with |
| [`Spider\Filesystem\Http\HttpResponse`](../api/httpresponse.md) | The response that client returns |
| [`Spider\Filesystem\Http\StreamHttpClient`](../api/streamhttpclient.md) | That client over PHP's `http` stream wrapper |

`QueueEnvelope` and `DeadLetterEntry` are used only by `RedisQueue`, and the `Spider\Filesystem\Http` classes only by `S3Filesystem`, so they share their status.

### Tracing and metrics

| Class | Role |
|---|---|
| [`Spider\Observability\Tracing\Tracer`](../api/tracer.md) | Starts and ends spans |
| [`Spider\Observability\Tracing\Span`](../api/span.md) | One traced operation |
| [`Spider\Observability\Tracing\TraceContext`](../api/tracecontext.md) | W3C `traceparent` parsing and generation |
| [`Spider\Observability\Tracing\SpanExporterInterface`](../api/spanexporterinterface.md) | Where finished spans go |
| [`Spider\Observability\Tracing\LogSpanExporter`](../api/logspanexporter.md) | Writes spans to the application log |
| [`Spider\Observability\Tracing\OtlpHttpSpanExporter`](../api/otlphttpspanexporter.md) | Sends spans to an OTLP/HTTP collector |
| [`Spider\Http\Middleware\TracingMiddleware`](../api/tracingmiddleware.md) | One root span per request |
| [`Spider\Observability\Metrics\MetricsInterface`](../api/metricsinterface.md) | Counters, gauges and histograms |
| [`Spider\Observability\Metrics\InMemoryMetrics`](../api/inmemorymetrics.md) | Process-scoped `MetricsInterface` |
| [`Spider\Observability\Metrics\MetricSample`](../api/metricsample.md) | One recorded value with its labels |
| [`Spider\Observability\Metrics\MetricType`](../api/metrictype.md) | Counter, gauge or histogram |
| [`Spider\Observability\Metrics\PrometheusExporter`](../api/prometheusexporter.md) | Prometheus text exposition format |

### MFA and passkeys

| Class | Role |
|---|---|
| [`Spider\Security\Auth\Mfa\Base32`](../api/base32.md) | RFC 4648 base32 for TOTP secrets |
| [`Spider\Security\Auth\Mfa\MfaProviderInterface`](../api/mfaproviderinterface.md) | Verifies a second factor |
| [`Spider\Security\Auth\Mfa\MfaRequiredException`](../api/mfarequiredexception.md) | A login that still needs a second factor |
| [`Spider\Security\Auth\Mfa\PasskeyProviderInterface`](../api/passkeyproviderinterface.md) | WebAuthn registration and assertion |
| [`Spider\Security\Auth\Mfa\RecoveryCode`](../api/recoverycode.md) | A recovery code and its stored hash |
| [`Spider\Security\Auth\Mfa\RecoveryCodeGenerator`](../api/recoverycodegenerator.md) | Generates and verifies recovery codes |
| [`Spider\Security\Auth\Mfa\TotpProvider`](../api/totpprovider.md) | RFC 6238 TOTP |
| [`Spider\Security\Auth\Mfa\TotpSecretRepositoryInterface`](../api/totpsecretrepositoryinterface.md) | Where an application keeps TOTP secrets |

### Compliance

| Class | Role |
|---|---|
| [`Spider\Compliance\FieldEncrypter`](../api/fieldencrypter.md) | Encrypts and decrypts `#[Pii]` properties |
| [`Spider\Compliance\Pii`](../api/pii.md) | Marks a property as personal data |
| [`Spider\Compliance\Consent\ConsentLoggerInterface`](../api/consentloggerinterface.md) | Append-only record of consent |
| [`Spider\Compliance\Consent\DatabaseConsentLogger`](../api/databaseconsentlogger.md) | That record in the `consent_log` table |
| [`Spider\Compliance\Erasure\ErasureRegistryInterface`](../api/erasureregistryinterface.md) | Handlers run when a subject asks to be erased |
| [`Spider\Compliance\Erasure\ErasureRegistry`](../api/erasureregistry.md) | In-memory implementation of that registry |
| [`Spider\Compliance\Retention\RetentionPolicyInterface`](../api/retentionpolicyinterface.md) | How long a record may be kept |
| [`Spider\Compliance\Retention\FixedTtlRetentionPolicy`](../api/fixedttlretentionpolicy.md) | One fixed retention period |

## Rules

- **May change in a 1.x minor release.** An experimental API can change or be removed in a minor release without first being deprecated. Such changes are listed in the changelog.
- **Security fixes still apply.** A vulnerability in an experimental module is handled under `SECURITY.md` like any other.
- **Only simple fixes in 1.0.** Within 1.0, experimental modules receive small, contained fixes, such as signing S3 requests in UTC. Redesigns wait for a minor release.
- **The list changes deliberately.** Promoting a class to stable, or adding one to the experimental set, changes its doc-comment, this page and the contract test together.

## Switching an integration on

The skeleton application runs none of the experimental modules by default. Each one is switched on explicitly:

| Integration | Default | Switched on by |
|---|---|---|
| Redis adapters | Database rate limiter, throttle store and queue; file cache; PHP's default session handler | `composer require predis/predis:^3.8`, then binding the Redis classes in `bootstrap.php` |
| S3 filesystem | `LocalFilesystem` under `Private/Storage` | `S3_BUCKET`, with `S3_ENDPOINT`, `S3_ACCESS_KEY_ID`, `S3_SECRET_ACCESS_KEY`, `S3_REGION` and optionally `S3_PUBLIC_BASE_URL` |
| Request tracing | No `TracingMiddleware` in either pipeline | `OTEL_EXPORTER_OTLP_ENDPOINT`, optionally `OTEL_SERVICE_NAME` |
| Metrics | Not wired | Building `InMemoryMetrics` or an own `MetricsInterface`, and serving `PrometheusExporter` output from a route |
| MFA and passkeys | Not wired | Implementing `TotpSecretRepositoryInterface` (and `PasskeyProviderInterface` for WebAuthn) and calling the providers from the login flow |
| Compliance | `ConsentLoggerInterface` and `ErasureRegistryInterface` are bound but unused | Calling them from application code; `FieldEncrypter` is built with `CryptoInterface` |

**Redis.** predis/predis is a suggested dependency, not a required one. After installing it, bind a client and the adapters you want in `bootstrap.php`:

```php
use Predis\Client;
use Psr\Clock\ClockInterface;
use Spider\Queue\QueueInterface;
use Spider\Queue\RedisQueue;
use Spider\Redis\PredisClient;
use Spider\Redis\RedisClientInterface;

$di->set(RedisClientInterface::class, fn () => new PredisClient(new Client('tcp://127.0.0.1:6379')));
$di->set(QueueInterface::class, fn ($c) => new RedisQueue($c->get(RedisClientInterface::class), $c->get(ClockInterface::class)));
```

**Tracing.** With `OTEL_EXPORTER_OTLP_ENDPOINT` set, `Public/index.php` adds `TracingMiddleware` to both pipelines and every request's root span is sent to that collector as OTLP/HTTP JSON. Without it no request is traced. A `Tracer` that application code resolves without an endpoint writes its spans to the application log.

**Compliance.** `migrate` creates the `consent_log` table that `DatabaseConsentLogger` writes to, whether or not the application records consent.

Webhook alerts are stable, not experimental, but follow the same rule: they are off until `ALERT_WEBHOOK_URL` is set.

## Known limitations

These gaps in the experimental modules are known in 1.0. They are documented rather than fixed in 1.0, and any of them may change in a 1.x minor release.

### Redis

- `RedisSessionHandler` does not lock sessions. When two requests in the same session run at the same time, the one that finishes last overwrites the other's changes.
- `RedisQueue` can, rarely, run a delayed job, or a job whose reservation expired, more than once when several workers poll the same queue.
- `RedisThrottleStore` keys do not expire. A key's state stays until a successful login clears it, and `prune()` does not remove it.

### Tracing and metrics

- The server span takes its span id from the incoming `traceparent` instead of starting a child span of it, so a tracing backend does not show it under the caller's span. `tracestate` is not passed on, and only version `00` of `traceparent` is accepted.
- `OtlpHttpSpanExporter` sends each span synchronously when the request ends, so the collector's response time, up to the exporter's timeout (2 seconds by default), adds to the response time.
- `InMemoryMetrics` keeps its values in the current process. Under PHP-FPM every worker has its own values and nothing combines them. Histograms are recorded as a sum and a count only.

### MFA and passkeys

- `TotpProvider` accepts a valid code again within its validity window (the current time step and one on each side by default); it does not record codes that were already used.
- MFA is not part of `SessionGuard`'s login. The application checks the second factor itself after the password.
- Passkeys are an interface only: Spider ships no implementation of `PasskeyProviderInterface`.

### Compliance

- `ErasureRegistry` starts empty. The application registers a handler for every place that stores a subject's data.
- Retention policies are not applied automatically; nothing runs them on a schedule.

## See also

- [Observability](./observability.md)
- [Security & Auth](./auth.md)
- [API Reference](../api/README.md)

## Changelog

- `1.0.0` — Initial version.

[Changelog]: ../../CHANGELOG.md
