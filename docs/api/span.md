---
id: api.span
title: Span
slug: /api/span
category: API Reference
since: 1.0.0
status: experimental
---

[Docs](../README.md) / [API Reference](./README.md) / **Span**

# Span

**Experimental.** Outside the SemVer promise. See [Stability](../architecture/stability.md).

*Class* · `Spider\Observability\Tracing\Span`

One traced operation. Mutable during its own lifetime (attributes, end time) but never shared across requests.

## Methods

### `__construct(string $traceId, string $spanId, ?string $parentSpanId, string $name, DateTimeImmutable $startedAt): mixed` {#span-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$traceId` | `string` |  |
| `$spanId` | `string` |  |
| `$parentSpanId` | `?string` |  |
| `$name` | `string` |  |
| `$startedAt` | `DateTimeImmutable` |  |

**Returns** `mixed`
**Since** 1.0.0

### `setAttribute(string $key, string|int|float|bool $value): void` {#span-setattribute}

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |
| `$value` | `string|int|float|bool` |  |

**Returns** `void`
**Since** 1.0.0

### `attributes(): array` {#span-attributes}

**Returns** `array<string, string|int|float|bool>`
**Since** 1.0.0

### `end(DateTimeImmutable $when): void` {#span-end}

| Parameter | Type | Description |
|---|---|---|
| `$when` | `DateTimeImmutable` |  |

**Returns** `void`
**Since** 1.0.0

### `endedAt(): ?DateTimeImmutable` {#span-endedat}

**Returns** `?DateTimeImmutable`
**Since** 1.0.0

### `durationSeconds(): ?float` {#span-durationseconds}

**Returns** `?float`
**Since** 1.0.0

