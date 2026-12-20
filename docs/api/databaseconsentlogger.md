---
id: api.databaseconsentlogger
title: DatabaseConsentLogger
slug: /api/databaseconsentlogger
category: API Reference
since: 1.0.0
status: experimental
---

[Docs](../README.md) / [API Reference](./README.md) / **DatabaseConsentLogger**

# DatabaseConsentLogger

**Experimental.** Outside the SemVer promise. See [Stability](../architecture/stability.md).

*Class* · `Spider\Compliance\Consent\DatabaseConsentLogger`

{@see ConsentLoggerInterface} backed by the query builder: every grant()/
withdraw() call appends a new row rather than mutating one, so the table
itself is the audit trail GDPR requires — see Migrations/ for the
`consent_log` table this expects.
hasConsent() breaks ties on `recorded_at` (DATETIME, one-second
resolution) by insertion order, so a grant and withdrawal recorded in the
same second resolve to whichever was written last — the same timestamp
granularity every other DB-backed table in this framework already accepts.

## Methods

### `__construct(Spider\Database\DatabaseInterface $db, Psr\Clock\ClockInterface $clock, string $table): mixed` {#databaseconsentlogger-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$db` | `Spider\Database\DatabaseInterface` |  |
| `$clock` | `Psr\Clock\ClockInterface` |  |
| `$table` | `string` |  |

**Returns** `mixed`
**Since** 1.0.0

### `grant(string $subjectId, string $purpose, array $context): void` {#databaseconsentlogger-grant}

| Parameter | Type | Description |
|---|---|---|
| `$subjectId` | `string` |  |
| `$purpose` | `string` |  |
| `$context` | `array` |  |

**Returns** `void`
**Since** 1.0.0

### `withdraw(string $subjectId, string $purpose, array $context): void` {#databaseconsentlogger-withdraw}

| Parameter | Type | Description |
|---|---|---|
| `$subjectId` | `string` |  |
| `$purpose` | `string` |  |
| `$context` | `array` |  |

**Returns** `void`
**Since** 1.0.0

### `hasConsent(string $subjectId, string $purpose): bool` {#databaseconsentlogger-hasconsent}

| Parameter | Type | Description |
|---|---|---|
| `$subjectId` | `string` |  |
| `$purpose` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

