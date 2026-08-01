---
id: api.transactionaltrait
title: TransactionalTrait
slug: /api/transactionaltrait
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **TransactionalTrait**

# TransactionalTrait

*Trait* · `Spider\Database\TransactionalTrait`

Shared {@see DatabaseInterface::transaction()} implementation for drivers.
A nested transaction() call reuses the outermost transaction rather than
starting a new one: PDO has no portable nested-transaction support without
driver-specific savepoints, so a nested call's failure really means "roll
back the whole outer transaction", which re-throwing up to the outermost
call achieves correctly.

## Methods

### `transaction(callable $callback): mixed` {#transactionaltrait-transaction}

| Parameter | Type | Description |
|---|---|---|
| `$callback` | `callable` |  |

**Returns** `mixed`
**Since** 1.0.0

