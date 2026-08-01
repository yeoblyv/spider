---
id: api.paginator
title: Paginator
slug: /api/paginator
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **Paginator**

# Paginator

*Class* · `Spider\Database\Paginator`

A single page of results from {@see Query::paginate()}, plus enough to render pagination controls.

## Methods

### `__construct(array $items, int $total, int $perPage, int $currentPage): mixed` {#paginator-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$items` | `array` | The current page's rows. |
| `$total` | `int` | Total rows matching the query, across every page. |
| `$perPage` | `int` |  |
| `$currentPage` | `int` |  |

**Returns** `mixed`
**Since** 1.0.0

### `lastPage(): int` {#paginator-lastpage}

**Returns** `int`
**Since** 1.0.0

### `hasMorePages(): bool` {#paginator-hasmorepages}

**Returns** `bool`
**Since** 1.0.0

