---
id: api.nonce
title: Nonce
slug: /api/nonce
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **Nonce**

# Nonce

*Class* · `Spider\Security\Csp\Nonce`

Per-request CSP nonce, generated once and reused for the lifetime of the
request so headers and inline script tags reference the same value.
The value is memoized on the instance rather than in a global or static
variable: the container registers this class as a shared service, which is
what makes it "one nonce per request" (see ADR-0001,
docs/adr/0001-execution-model.md) without any global mutable state.

## Methods

### `get(): string` {#nonce-get}

**Returns** `string`
**Since** 1.0.0

