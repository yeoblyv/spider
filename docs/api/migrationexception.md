---
id: api.migrationexception
title: MigrationException
slug: /api/migrationexception
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **MigrationException**

# MigrationException

*Class* · `Spider\Database\Migration\MigrationException`

Describes a migration failure or an unavailable migration lock.

## Methods

### `__construct(string $message, ?string $migrationVersion, ?Throwable $previous): mixed` {#migrationexception-__construct}

Create a migration exception.

| Parameter | Type | Description |
|---|---|---|
| `$message` | `string` |  |
| `$migrationVersion` | `?string` |  |
| `$previous` | `?Throwable` |  |

**Returns** `mixed`
**Since** 1.0.0

### `failed(string $version, string $direction, Throwable $previous): Spider\Database\Migration\MigrationException` {#migrationexception-failed}

Create an exception for a migration that failed while running.

| Parameter | Type | Description |
|---|---|---|
| `$version` | `string` |  |
| `$direction` | `string` |  |
| `$previous` | `Throwable` |  |

**Returns** `Spider\Database\Migration\MigrationException`
**Since** 1.0.0

### `locked(): Spider\Database\Migration\MigrationException` {#migrationexception-locked}

Create an exception for a lock held by another migration run.

**Returns** `Spider\Database\Migration\MigrationException`
**Since** 1.0.0

### `lockUnavailable(): Spider\Database\Migration\MigrationException` {#migrationexception-lockunavailable}

Create an exception for a lock that could not be acquired.

**Returns** `Spider\Database\Migration\MigrationException`
**Since** 1.0.0

### `missingFile(string $version): Spider\Database\Migration\MigrationException` {#migrationexception-missingfile}

Create an exception for a version whose migration file is missing.

| Parameter | Type | Description |
|---|---|---|
| `$version` | `string` |  |

**Returns** `Spider\Database\Migration\MigrationException`
**Since** 1.0.0

### `version(): ?string` {#migrationexception-version}

Return the migration version associated with this exception, if any.

**Returns** `?string`
**Since** 1.0.0

