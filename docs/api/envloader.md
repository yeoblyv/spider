---
id: api.envloader
title: EnvLoader
slug: /api/envloader
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **EnvLoader**

# EnvLoader

*Class* · `Spider\Config\EnvLoader`

Minimal `.env` file loader: populates the process environment from
`KEY=VALUE` lines without overriding a variable the host environment
already defines.
This is intentionally small and dependency-free. It exists to get secrets
out of versioned configuration before Composer is introduced; a
dependency-managed loader may replace it once the package layer lands.

## Methods

### `load(string $filePath): void` {#envloader-load}

Parse a `.env` file and expose its variables via `getenv()`/`$_ENV`. Silently does nothing if the file is missing, so environments that inject variables another way (containers, CI) are unaffected. A UTF-8 byte order mark is ignored.

| Parameter | Type | Description |
|---|---|---|
| `$filePath` | `string` | Absolute path to the `.env` file. |

**Returns** `void`
**Throws** `InvalidConfigurationException` — When the file is not UTF-8 (a UTF-16 byte order mark or a NUL byte).
**Since** 1.0.0

### `get(string $name, mixed $default): mixed` {#envloader-get}

Read an environment variable, falling back to a default when unset.

| Parameter | Type | Description |
|---|---|---|
| `$name` | `string` | Variable name. |
| `$default` | `mixed` | Value returned when the variable is not set. |

**Returns** `mixed`
**Since** 1.0.0

