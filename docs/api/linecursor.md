---
id: api.linecursor
title: LineCursor
slug: /api/linecursor
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **LineCursor**

# LineCursor

*Class* · `Spider\Markdown\Block\LineCursor`

Walks a single line while tracking both its byte offset and its rendered
column, where a tab advances to the next multiple of 4 (CommonMark §2.2).
Tabs are never expanded in the source; only the *portion* of a tab needed
to satisfy an indentation check is consumed. A partially-consumed tab
leaves `$pendingSpaces` virtual space columns sitting at the cursor before
the next real byte — every read below checks those first — which is what
makes a 1-tab indent behave as "4 columns of indent" for block-structure
purposes while a tab inside code-block content stays a literal tab byte.

## Methods

### `__construct(string $line): mixed` {#linecursor-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$line` | `string` |  |

**Returns** `mixed`
**Since** 1.0.0

### `column(): int` {#linecursor-column}

**Returns** `int`
**Since** 1.0.0

### `offset(): int` {#linecursor-offset}

**Returns** `int`
**Since** 1.0.0

### `atEnd(): bool` {#linecursor-atend}

**Returns** `bool`
**Since** 1.0.0

### `peek(): ?string` {#linecursor-peek}

**Returns** `?string`
**Since** 1.0.0

### `advanceChar(): void` {#linecursor-advancechar}

Advances past exactly one column-width of content (of any kind).

**Returns** `void`
**Since** 1.0.0

### `blankAhead(): bool` {#linecursor-blankahead}

Whether only whitespace remains from the cursor to end of line.

**Returns** `bool`
**Since** 1.0.0

### `consumeIndent(int $maxColumns): int` {#linecursor-consumeindent}

Consumes up to `$maxColumns` columns of leading space/tab, whichever comes first.

| Parameter | Type | Description |
|---|---|---|
| `$maxColumns` | `int` |  |

**Returns** `int` — columns actually consumed
**Since** 1.0.0

### `consumeAllIndent(): int` {#linecursor-consumeallindent}

Consumes any amount of leading space/tab; returns the columns consumed.

**Returns** `int`
**Since** 1.0.0

### `restOfLine(): string` {#linecursor-restofline}

The remainder of the line from the cursor onward, restoring any partially-consumed tab as literal spaces.

**Returns** `string`
**Since** 1.0.0

### `raw(): string` {#linecursor-raw}

**Returns** `string`
**Since** 1.0.0

### `snapshot(): array` {#linecursor-snapshot}

**Returns** `array{int, int, int}`
**Since** 1.0.0

### `restore(array $state): void` {#linecursor-restore}

| Parameter | Type | Description |
|---|---|---|
| `$state` | `array` |  |

**Returns** `void`
**Since** 1.0.0

