---
id: api.filecache
title: FileCache
slug: /api/filecache
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **FileCache**

# FileCache

*Class* · `Spider\Cache\FileCache`

File-backed cache: one file per key under $directory, so entries persist
across requests — the shape PHP-FPM's shared-nothing model (ADR-0001)
needs for anything that must survive between requests without a database
round-trip (route/config caching; see Spider\Http\Cache and Spider\Config\Cache).
Entries are PHP-serialized by Spider itself, read back only from this
process-owned directory — never from user input — so this is not the
"unserialize() untrusted data" hazard the security spec (§II.3) warns
about; it is the same trust boundary as a session file.

## Methods

### `__construct(string $directory, Psr\Clock\ClockInterface $clock): mixed` {#filecache-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$directory` | `string` |  |
| `$clock` | `Psr\Clock\ClockInterface` |  |

**Returns** `mixed`
**Since** 1.0.0

### `clear(): bool` {#filecache-clear}

**Returns** `bool`
**Since** 1.0.0

