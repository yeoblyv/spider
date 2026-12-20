---
id: api.lastresorterrorhandler
title: LastResortErrorHandler
slug: /api/lastresorterrorhandler
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **LastResortErrorHandler**

# LastResortErrorHandler

*Class* · `Spider\Http\LastResortErrorHandler`

The last line of defence in a front controller: anything thrown outside
the middleware pipeline (while the container is built, for example) ends
here instead of in PHP's default fatal error output, which shows paths
and traces.
handle() logs the exception through error_log() and answers with a plain
`500 Internal Server Error`; only in debug mode does the body also name the
exception. applyIniDefaults() turns off error display unless debugging.

## Methods

### `__construct(bool $debug): mixed` {#lastresorterrorhandler-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$debug` | `bool` |  |

**Returns** `mixed`
**Since** 1.0.0

### `applyIniDefaults(): void` {#lastresorterrorhandler-applyinidefaults}

Shows PHP errors only in debug mode, keeps logging them, and removes the X-Powered-By header. expose_php itself can only be set in php.ini.

**Returns** `void`
**Since** 1.0.0

### `handle(Throwable $e): void` {#lastresorterrorhandler-handle}

Logs $e and answers 500 when headers can still be sent. Never throws.

| Parameter | Type | Description |
|---|---|---|
| `$e` | `Throwable` |  |

**Returns** `void`
**Since** 1.0.0

