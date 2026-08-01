---
id: api.controllerinterface
title: ControllerInterface
slug: /api/controllerinterface
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **ControllerInterface**

# ControllerInterface

*Interface* · `Spider\Mvc\ControllerInterface`

## Methods

### `__init(Psr\Http\Message\ServerRequestInterface $req, Spider\Mvc\View $view, array $routeParams): void` {#controllerinterface-__init}

Inject the request context before an action runs. Called by the Dispatcher.

| Parameter | Type | Description |
|---|---|---|
| `$req` | `Psr\Http\Message\ServerRequestInterface` |  |
| `$view` | `Spider\Mvc\View` |  |
| `$routeParams` | `array` |  |

**Returns** `void`
**Since** 1.0.0

