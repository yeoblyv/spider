---
id: api.eventdispatcher
title: EventDispatcher
slug: /api/eventdispatcher
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **EventDispatcher**

# EventDispatcher

*Class* · `Spider\Event\EventDispatcher`

A PSR-14 event dispatcher that calls the provider's listeners one after
another, in the order the provider returns them.
For a stoppable event it checks isPropagationStopped() before every
listener, the first included, and returns as soon as it is true. An
exception thrown by a listener reaches the caller unchanged, and the
remaining listeners do not run.

## Methods

### `__construct(Psr\EventDispatcher\ListenerProviderInterface $listeners): mixed` {#eventdispatcher-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$listeners` | `Psr\EventDispatcher\ListenerProviderInterface` |  |

**Returns** `mixed`
**Since** 1.0.0

### `dispatch(object $event): object` {#eventdispatcher-dispatch}

Pass $event to its listeners and return the same object, which they may have changed.

| Parameter | Type | Description |
|---|---|---|
| `$event` | `object` |  |

**Returns** `object`
**Since** 1.0.0

