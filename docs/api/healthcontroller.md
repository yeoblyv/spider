---
id: api.healthcontroller
title: HealthController
slug: /api/healthcontroller
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **HealthController**

# HealthController

*Class* · `Spider\Http\Health\HealthController`

Liveness and readiness endpoints (roadmap §6), the standard split an
orchestrator expects: liveness answers "is the process up", readiness
answers "is it up *and* able to serve traffic".

## Methods

### `__construct(Spider\Database\DatabaseInterface $db): mixed` {#healthcontroller-__construct}

| Parameter | Type | Description |
|---|---|---|
| `$db` | `Spider\Database\DatabaseInterface` |  |

**Returns** `mixed`
**Since** 1.0.0

### `health(Psr\Http\Message\ServerRequestInterface $req): Psr\Http\Message\ResponseInterface` {#healthcontroller-health}

Liveness: the process is up and the pipeline runs. Deliberately checks nothing external — a database outage must not make this fail, or an orchestrator would kill an otherwise-healthy process over a problem restarting it cannot fix.

| Parameter | Type | Description |
|---|---|---|
| `$req` | `Psr\Http\Message\ServerRequestInterface` |  |

**Returns** `Psr\Http\Message\ResponseInterface`
**Since** 1.0.0

### `ready(Psr\Http\Message\ServerRequestInterface $req): Psr\Http\Message\ResponseInterface` {#healthcontroller-ready}

Readiness: the process is up and its critical dependencies answer.

| Parameter | Type | Description |
|---|---|---|
| `$req` | `Psr\Http\Message\ServerRequestInterface` |  |

**Returns** `Psr\Http\Message\ResponseInterface`
**Since** 1.0.0

