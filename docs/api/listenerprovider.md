---
id: api.listenerprovider
title: ListenerProvider
slug: /api/listenerprovider
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **ListenerProvider**

# ListenerProvider

*Class* · `Spider\Event\ListenerProvider`

A PSR-14 listener provider that holds listeners registered with listen().
A listener receives every event that is an instance of the class or
interface it was registered for, so a listener for a parent class or an
interface also receives subclass events. Listeners run by priority, the
highest first; listeners with the same priority run in registration order.
To build a listener's service only when an event arrives, register a
closure that resolves it from the container.

## Methods

### `listen(string $eventClass, callable $listener, int $priority): void` {#listenerprovider-listen}

Register $listener for events that are instances of $eventClass.

| Parameter | Type | Description |
|---|---|---|
| `$eventClass` | `string` | A class or interface name. |
| `$listener` | `callable` | Called with the event; its return value is ignored. |
| `$priority` | `int` | Higher runs earlier; equal priorities keep registration order. |

**Returns** `void`
**Throws** `\InvalidArgumentException` — When $eventClass names no class or interface.
**Since** 1.0.0

### `getListenersForEvent(object $event): iterable` {#listenerprovider-getlistenersforevent}

The listeners for $event, highest priority first, then in registration order.

| Parameter | Type | Description |
|---|---|---|
| `$event` | `object` |  |

**Returns** `list<callable>`
**Since** 1.0.0

