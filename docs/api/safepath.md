---
id: api.safepath
title: SafePath
slug: /api/safepath
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **SafePath**

# SafePath

*Class* · `Spider\Path\SafePath`

Path traversal guard for user-supplied request paths.

## Methods

### `resolveInside(string $baseDir, string $requestPath): ?string` {#safepath-resolveinside}

Join $baseDir with $requestPath and confirm the result stays inside $baseDir. Returns the absolute path, or null if it escapes the base or contains an illegal sequence. $requestPath is a path, not a URL: '?', '#' and leading slashes are ordinary characters, so '//x/a.css' means 'x/a.css' inside the base. A ':' is refused on every OS, because on Windows it addresses an NTFS alternate data stream ('index.php::$DATA') rather than a file.

| Parameter | Type | Description |
|---|---|---|
| `$baseDir` | `string` |  |
| `$requestPath` | `string` |  |

**Returns** `?string`
**Since** 1.0.0

