---
id: api.fixedttlretentionpolicy
title: FixedTtlRetentionPolicy
slug: /api/fixedttlretentionpolicy
category: API Reference
since: 1.0.0
status: experimental
---

[Docs](../README.md) / [API Reference](./README.md) / **FixedTtlRetentionPolicy**

# FixedTtlRetentionPolicy

**Experimental.** Outside the SemVer promise. See [Stability](../architecture/stability.md).

*Class* · `Spider\Compliance\Retention\FixedTtlRetentionPolicy`

A {@see RetentionPolicyInterface} with a single fixed TTL, reading each
record's own recorded-at timestamp via a caller-supplied accessor — the
generic case covering most retention rules (e.g. "delete audit log
entries after 90 days"). A record-type-specific rule (variable TTL by
category, legal-hold exceptions) implements the interface directly instead.

## Methods

### `__construct(Psr\Clock\ClockInterface $clock, int $ttlSeconds, callable $recordedAt): mixed` {#fixedttlretentionpolicy-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$clock` | `Psr\Clock\ClockInterface` |  |
| `$ttlSeconds` | `int` |  |
| `$recordedAt` | `callable` | Reads the record's creation/recording timestamp. |

**Returns** `mixed`
**Since** 1.0.0

### `isExpired(object|array $record): bool` {#fixedttlretentionpolicy-isexpired}

| Parameter | Type | Description |
|---|---|---|
| `$record` | `object|array` |  |

**Returns** `bool`
**Since** 1.0.0

### `getTtlSeconds(): int` {#fixedttlretentionpolicy-getttlseconds}

**Returns** `int`
**Since** 1.0.0

